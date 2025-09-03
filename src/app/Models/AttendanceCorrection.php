<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class AttendanceCorrection extends Model {
    protected $fillable=['attendance_id','user_id','req_clock_in_at','req_clock_out_at','req_breaks','note','status'];
    protected $casts=['req_clock_in_at'=>'datetime','req_clock_out_at'=>'datetime','req_breaks'=>'array'];
  }
