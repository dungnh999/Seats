<?php
namespace App\Models;
use App\Enums\RegistrationStatus;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
class Registration extends Model
{
    protected $fillable=['name','email'];
    protected $hidden=['email','active_email','cancel_token_hash'];
    protected $dateFormat='Y-m-d H:i:s.u';
    protected function casts(): array { return ['status'=>RegistrationStatus::class,'cancelled_at'=>'immutable_datetime']; }
    public function event(): BelongsTo { return $this->belongsTo(Event::class); }
    public function scopeConfirmed(Builder $q): Builder { return $q->where('status',RegistrationStatus::Confirmed); }
    public function scopeWaitlisted(Builder $q): Builder { return $q->where('status',RegistrationStatus::Waitlisted); }
    public function scopeActive(Builder $q): Builder { return $q->whereIn('status',['confirmed','waitlisted']); }
}
