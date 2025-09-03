<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Attendance extends Model
{
    protected $fillable = [
        'user_id','work_date','clock_in_at','clock_out_at','break_minutes',
    ];

    protected $casts = [
        'work_date'    => 'date',
        'clock_in_at'  => 'datetime',
        'clock_out_at' => 'datetime',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** 就業合計(分) = 退勤-出勤-休憩 */
    public function totalMinutes(): ?int
    {
        if (!$this->clock_in_at || !$this->clock_out_at) return null;
        $diff = $this->clock_out_at->diffInMinutes($this->clock_in_at);
        return max(0, $diff - (int)$this->break_minutes);
    }

    /** H:i 形式へ（nullは空文字） */
    public static function fmt(?Carbon $dt): string
    {
        return $dt ? $dt->timezone('Asia/Tokyo')->format('H:i') : '';
    }
    public static function fmtMinutes(?int $min): string
    {
        if ($min === null) return '';
        $h = intdiv($min, 60);
        $m = $min % 60;
        return sprintf('%d:%02d', $h, $m);
    }
    public function breaks(){ return $this->hasMany(\App\Models\AttendanceBreak::class); }
    public function corrections(){ return $this->hasMany(\App\Models\AttendanceCorrection::class); }

    public function recalcBreakMinutes(): int {
        $sum = $this->breaks()->whereNotNull('start_at')->whereNotNull('end_at')->get()
            ->reduce(fn($c,$b)=>$c+$b->end_at->diffInMinutes($b->start_at),0);
        $this->break_minutes = $sum; $this->save(); return $sum;
    }

}
