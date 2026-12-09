<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Test extends Model
{
    use HasFactory;

    /** Minutes after the scheduled start during which a student can still begin the test; after that it is locked. */
    public const START_GRACE_MINUTES = 30;

    protected $fillable = [
        'test_name',
        'test_type',
        'duration',
        'section_id',
        'class_id',
        'course_id',
        'created_by',
        'is_started',
        'scheduled_date',

    ];


    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function section()
    {
        return $this->belongsTo(Section::class);
    }

    public function course()
    {
        return $this->belongsTo(Course::class);
    }

    public function questions()
    {
        return $this->hasMany(Question::class);
    }

    // Test.php
    public function schoolClass()
    {
        return $this->belongsTo(SchoolClass::class, 'class_id');
    }

    public function submittedBy()
    {
        return $this->belongsTo(User::class, 'submitted_by');
    }

    public function approvedBy()
    {
        return $this->belongsTo(User::class, 'approved_by');
    }

    public function createdBy()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    protected $casts = [
        'submission_date' => 'datetime',
        'approval_date' => 'datetime',
    ];

    public function scheduledBy()
    {
        return $this->belongsTo(User::class, 'scheduled_by');
    }

    public function classes()
    {
        return $this->belongsToMany(SchoolClass::class, 'test_class', 'test_id', 'school_class_id');
    }
}
