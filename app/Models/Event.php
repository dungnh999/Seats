<?php
namespace App\Models;
use App\Enums\RegistrationStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
class Event extends Model
{
    protected $fillable=['title','starts_at','capacity'];
    protected $dateFormat='Y-m-d H:i:s.u';
    protected function casts(): array { return ['starts_at'=>'immutable_datetime','capacity'=>'integer']; }
    public function registrations(): HasMany { return $this->hasMany(Registration::class); }
    public function confirmedRegistrations(): HasMany { return $this->registrations()->where('status',RegistrationStatus::Confirmed); }
    public function waitlistedRegistrations(): HasMany { return $this->registrations()->where('status',RegistrationStatus::Waitlisted)->orderBy('id'); }
}
