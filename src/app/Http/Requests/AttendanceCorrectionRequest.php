<?php
namespace App\Http\Requests;
use Illuminate\Foundation\Http\FormRequest;
use Carbon\Carbon;

class AttendanceCorrectionRequest extends FormRequest {
  public function authorize(): bool { return true; }
  public function rules(): array {
    return [
      'attendance_id'=>['required','integer','min:1'],
      'work_date'    =>['required','date_format:Y-m-d'],
      'in_time'      =>['nullable','date_format:H:i'],
      'out_time'     =>['nullable','date_format:H:i'],
      'breaks'       =>['array'],
      'breaks.*.start'=>['nullable','date_format:H:i'],
      'breaks.*.end'  =>['nullable','date_format:H:i'],
      'note'         =>['required','string'],
    ];
  }
  public function messages(): array { return ['note.required'=>'備考を記入してください']; }
  public function withValidator($v){
    $v->after(function($v){
      $tz='Asia/Tokyo'; $wd=$this->input('work_date');
      $in =$this->input('in_time')  ? Carbon::createFromFormat('Y-m-d H:i',"$wd ".$this->input('in_time'),$tz):null;
      $out=$this->input('out_time') ? Carbon::createFromFormat('Y-m-d H:i',"$wd ".$this->input('out_time'),$tz):null;
      if($in && $out && $in->gt($out)){ $v->errors()->add('in_time','出勤時間もしくは退勤時間が不適切な値です'); }
      foreach((array)$this->input('breaks',[]) as $i=>$b){
        $bs=$b['start']??null; $be=$b['end']??null;
        if(!$bs && !$be) continue;
        $bsDT=$bs?Carbon::createFromFormat('Y-m-d H:i',"$wd $bs",$tz):null;
        $beDT=$be?Carbon::createFromFormat('Y-m-d H:i',"$wd $be",$tz):null;
        if($bsDT && (($in && $bsDT->lt($in)) || ($out && $bsDT->gt($out))))
          $v->errors()->add("breaks.$i.start",'休憩時間が不適切な値です');
        if($beDT && $out && $beDT->gt($out))
          $v->errors()->add("breaks.$i.end",'休憩時間もしくは退勤時間が不適切な値です');
        if($bsDT && $beDT && $bsDT->gt($beDT))
          $v->errors()->add("breaks.$i.start",'休憩時間が不適切な値です');
      }
    });
  }
}
