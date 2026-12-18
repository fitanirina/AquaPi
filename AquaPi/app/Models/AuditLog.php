<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AuditLog extends Model
{
    protected $table = 'audit_logs';
    public $timestamps = false;
    protected $fillable = ['user_id', 'exploitation_id', 'event', 'route_name', 'method', 'subject_type', 'subject_id', 'ip_address', 'created_at'];
    protected $casts = ['created_at' => 'datetime'];

    public function user() { return $this->belongsTo(User::class); }
    public function exploitation() { return $this->belongsTo(Exploitation::class); }
}
