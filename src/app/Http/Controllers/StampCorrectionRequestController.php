<?php
namespace App\Http\Controllers;
use App\Http\Requests\AttendanceCorrectionRequest;
use App\Models\Attendance;
use App\Models\AttendanceCorrection;
use Illuminate\Support\Facades\Auth;
use Carbon\Carbon;

class StampCorrectionRequestController extends Controller {
  public function submit(AttendanceCorrectionRequest $request){
    $att=Attendance::where('id',$request->attendance_id)->where('user_id',Auth::id())->firstOrFail();
    if(AttendanceCorrection::where('attendance_id',$att->id)->where('status','pending')->exists()){
      return redirect()->route('attendance.detail',['id'=>$att->id])->with('error','承認待ちのため修正はできません。');
    }
    $tz='Asia/Tokyo'; $wd=$request->work_date;
    $in =$request->filled('in_time')  ? Carbon::createFromFormat('Y-m-d H:i',"$wd ".$request->in_time,$tz):null;
    $out=$request->filled('out_time') ? Carbon::createFromFormat('Y-m-d H:i',"$wd ".$request->out_time,$tz):null;
    $br=[]; foreach((array)$request->input('breaks',[]) as $b){ $s=$b['start']??null;$e=$b['end']??null;
      if(!$s && !$e) continue;
      $br[]=['start'=>$s?Carbon::createFromFormat('Y-m-d H:i',"$wd $s",$tz)->format('Y-m-d H:i:s'):null,
             'end'  =>$e?Carbon::createFromFormat('Y-m-d H:i',"$wd $e",$tz)->format('Y-m-d H:i:s'):null];
    }
    AttendanceCorrection::create([
      'attendance_id'=>$att->id,'user_id'=>Auth::id(),
      'req_clock_in_at'=>$in,'req_clock_out_at'=>$out,'req_breaks'=>$br,
      'note'=>$request->note,'status'=>'pending',
    ]);
    return redirect()->route('attendance.detail',['id'=>$att->id])->with('success','修正申請を受け付けました。');
  }
}
