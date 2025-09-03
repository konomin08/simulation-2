<?php

namespace App\Http\Controllers;

use App\Models\Attendance;
use App\Models\AttendanceCorrection;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class AttendanceController extends Controller
{
    /** 勤怠登録画面（当日のレコードで状態を判定） */
    public function index(Request $request)
    {
        $tz  = 'Asia/Tokyo';
        $now = Carbon::now($tz)->locale('ja');

        $dateLabel = $now->isoFormat('YYYY年M月D日(ddd)');
        $timeLabel = $now->format('H:i');

        $att = Attendance::firstOrNew([
            'user_id'   => Auth::id(),
            'work_date' => $now->toDateString(),
        ]);

        $inBreak = (bool) $request->session()->get('att_active_break_id')
                 ?: (bool) $request->session()->get('att_break_started_at');

        $state = 'before';
        if ($att->clock_in_at && !$att->clock_out_at && !$inBreak) $state = 'working';
        if ($att->clock_in_at && !$att->clock_out_at &&  $inBreak) $state = 'break';
        if ($att->clock_out_at) $state = 'after';

        return view('attendance.create', compact('state', 'dateLabel', 'timeLabel'));
    }

    /** 出勤 */
    public function clockIn(Request $request)
    {
        $tz  = 'Asia/Tokyo';
        $now = Carbon::now($tz);

        $att = Attendance::firstOrCreate(
            ['user_id' => Auth::id(), 'work_date' => $now->toDateString()],
            []
        );

        if (!$att->clock_in_at) {
            $att->clock_in_at = $now;
            $att->save();
        }

        $request->session()->forget('att_break_started_at');
        $request->session()->forget('att_active_break_id');

        return redirect()->route('attendance.create');
    }

    /** 休憩入（休憩明細テーブルに開始を記録） */
    public function breakIn(Request $request)
    {
        $tz  = 'Asia/Tokyo';
        $now = Carbon::now($tz);

        $att = Attendance::firstOrCreate(
            ['user_id' => Auth::id(), 'work_date' => $now->toDateString()],
            []
        );

        if (!$request->session()->get('att_active_break_id')) {
            $break = $att->breaks()->create(['start_at' => $now]);
            $request->session()->put('att_active_break_id', $break->id);
        }

        $request->session()->forget('att_break_started_at');

        return redirect()->route('attendance.create');
    }

    /** 休憩戻（休憩明細の終了を記録し、合計分を再計算） */
    public function breakOut(Request $request)
    {
        $tz  = 'Asia/Tokyo';
        $now = Carbon::now($tz);

        $att = Attendance::firstOrCreate(
            ['user_id' => Auth::id(), 'work_date' => $now->toDateString()],
            []
        );

        $id = $request->session()->pull('att_active_break_id');
        if ($id) {
            $break = $att->breaks()->where('id', $id)->first();
            if ($break && !$break->end_at) {
                $break->end_at = $now;
                $break->save();

                $att->recalcBreakMinutes();
            }
        }

        $request->session()->forget('att_break_started_at');

        return redirect()->route('attendance.create');
    }

    /** 退勤（休憩中なら締めてから退勤 → 合計再計算） */
    public function clockOut(Request $request)
    {
        $tz  = 'Asia/Tokyo';
        $now = Carbon::now($tz);

        $att = Attendance::firstOrCreate(
            ['user_id' => Auth::id(), 'work_date' => $now->toDateString()],
            []
        );

        $id = $request->session()->pull('att_active_break_id');
        if ($id) {
            $break = $att->breaks()->where('id', $id)->first();
            if ($break && !$break->end_at) {
                $break->end_at = $now;
                $break->save();
            }
        }

        $att->clock_out_at = $now;
        $att->save();

        $att->recalcBreakMinutes();

        $request->session()->forget('att_break_started_at');

        return redirect()->route('attendance.create');
    }

    /** 勤怠一覧（月表示・自分のみ・空の日も行を出す） */
    public function list(Request $request)
    {
        $tz = 'Asia/Tokyo';
        $ym = (string) $request->query('ym');

        $base = ($ym && preg_match('/^\d{4}-\d{2}$/', $ym))
            ? Carbon::createFromFormat('Y-m', $ym, $tz)->startOfMonth()
            : Carbon::now($tz)->startOfMonth();

        $start = $base->copy();
        $end   = $base->copy()->endOfMonth();

        $list = Attendance::where('user_id', Auth::id())
            ->whereBetween('work_date', [$start->toDateString(), $end->toDateString()])
            ->get();

        $attByDate = [];
        foreach ($list as $att) {
            $key = $att->work_date instanceof Carbon
                ? $att->work_date->timezone($tz)->toDateString()
                : substr((string) $att->work_date, 0, 10);
            $attByDate[$key] = $att;
        }

        $rows = [];
        for ($d = $start->copy(); $d->lte($end); $d->addDay()) {
            $key = $d->toDateString();
            $att = $attByDate[$key] ?? null;

            $in  = $att && $att->clock_in_at  ? Carbon::parse($att->clock_in_at,  $tz)->format('H:i') : '';
            $out = $att && $att->clock_out_at ? Carbon::parse($att->clock_out_at, $tz)->format('H:i') : '';

            $breakMin = $att ? (int) $att->break_minutes : null;
            $totalMin = null;
            if ($att && $att->clock_in_at && $att->clock_out_at) {
                $totalMin = Carbon::parse($att->clock_out_at, $tz)
                            ->diffInMinutes(Carbon::parse($att->clock_in_at, $tz))
                            - $breakMin;
                $totalMin = max(0, $totalMin);
            }

            $rows[] = [
                'date'  => $d->isoFormat('MM/DD(ddd)'),
                'in'    => $in,
                'out'   => $out,
                'break' => $breakMin === null ? '' : sprintf('%d:%02d', intdiv($breakMin, 60), $breakMin % 60),
                'total' => $totalMin === null ? '' : sprintf('%d:%02d', intdiv($totalMin, 60), $totalMin % 60),
                'id'    => $att->id ?? null,
            ];
        }

        $currYm = $start->format('Y-m');
        $prevYm = $start->copy()->subMonth()->format('Y-m');
        $nextYm = $start->copy()->addMonth()->format('Y-m');

        return view('attendance.list', compact('rows', 'currYm', 'prevYm', 'nextYm'));
    }

    private function totalMinutes(Attendance $att): ?int
    {
        if (!$att->clock_in_at || !$att->clock_out_at) return null;
        $diff = $att->clock_out_at->diffInMinutes($att->clock_in_at);
        return max(0, $diff - (int) $att->break_minutes);
    }

    private function fmtMinutes(?int $min): string
    {
        if ($min === null) return '';
        $h = intdiv($min, 60);
        $m = $min % 60;
        return sprintf('%d:%02d', $h, $m);
    }

    public function detail($id)
    {
        $tz = 'Asia/Tokyo';

        $att = \App\Models\Attendance::with(['breaks' => function ($q) {
                $q->orderBy('start_at');
            }])
            ->where('user_id', \Auth::id())
            ->where('id', $id)
            ->firstOrFail();

        $pendingCorrection = \App\Models\AttendanceCorrection::where('attendance_id', $att->id)
            ->where('status', 'pending')
            ->latest()
            ->first();
        $pending = (bool) $pendingCorrection;

        $userName = \Auth::user()->name;
        $dateY  = $att->work_date ? $att->work_date->timezone($tz)->format('Y') : substr((string)$att->work_date, 0, 4);
        $dateMD = $att->work_date ? $att->work_date->timezone($tz)->format('n月j日') : '';

        return view('attendance.detail', compact('att', 'pending', 'pendingCorrection', 'userName', 'dateY', 'dateMD'));
    }

}
