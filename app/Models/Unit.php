<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class Unit extends Model { protected $fillable = ['name', 'serial_factor']; protected $casts = ['serial_factor' => 'int']; }
