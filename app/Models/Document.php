<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Document extends Model
{
    use HasFactory;

    protected $fillable = [
        'title',
        'description',
        'file_path',
        'file_name',
        'file_type',
        'file_size',
        'category_id',
        'department_id',
        'uploaded_by',
        'access_level',
        'download_count'
    ];

    public function scopeVisibleTo($query, $user)
    {
        // 1. Admin: Sees everything
        if ($user->role === 'admin') {
            return $query;
        }

        // 2. Manager: Public + Own Uploads + Department Files
        if ($user->role === 'manager') {
            return $query->where(function ($q) use ($user) {
                $q->where('access_level', 'public')
                  ->orWhere('uploaded_by', $user->id)
                  ->orWhere(function ($sub) use ($user) {
                      $sub->where('access_level', 'department')
                          ->where('department_id', $user->department_id);
                  });
            });
        }

        // 3. Employee: Public documents only
        if ($user->role === 'employee') {
            return $query->where('access_level', 'public');
        }

        // 4. Safety Net: If role is unknown, return no results
        return $query->whereRaw('1=0');
    }

    // Relationships
    public function category() { 
        return $this->belongsTo(DocumentCategory::class, 'category_id'); 
    }
    
    public function department() { 
        return $this->belongsTo(Department::class); 
    }
    
    public function uploader() { 
        return $this->belongsTo(User::class, 'uploaded_by'); 
    }
}