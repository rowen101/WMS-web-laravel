<?php

namespace App\Models\Core;

use Carbon\Carbon;
use App\Models\MainModel;
use Illuminate\Auth\Authenticatable;
use Illuminate\Auth\MustVerifyEmail;
use Illuminate\Auth\Passwords\CanResetPassword;
use Illuminate\Contracts\Auth\Access\Authorizable as AuthorizableContract;
use Illuminate\Contracts\Auth\Authenticatable as AuthenticatableContract;
use Illuminate\Contracts\Auth\CanResetPassword as CanResetPasswordContract;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Foundation\Auth\Access\Authorizable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Facades\Hash;
use App\Models\Wms\Warehouse;
use App\Models\Wms\WmWarehouse;
use Spatie\Permission\Traits\HasRoles;
use Laravel\Sanctum\HasApiTokens;

class User extends MainModel implements AuthenticatableContract,AuthorizableContract,CanResetPasswordContract
{
    use Authenticatable, Authorizable, CanResetPassword, MustVerifyEmail, HasFactory, Notifiable, SoftDeletes, HasRoles, HasApiTokens;

    protected $table = "core_users";
    protected $primaryKey = 'id';
    protected $guarded = ['id','uuid'];


    /**
     * The attributes that should be hidden for serialization.
     *
     * @var array<int, string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * The attributes that should be cast.
     *
     * @var array<string, string>
     */
    protected $casts = [
        'email_verified_at' => 'datetime',
    ];


    public function enableUserTwoFactor($userID, $secretKey) {
        //user model must be explicitly called prior calling the enable function
        if (!$this->find($userID)) return 'User ID specified not valid!';
        if (!$secretKey) return 'Secret key not specified';

        $this->userUse2FactorAuthentication = 1;
        $this->user2FactorAuthenticationPrivateKey = $secretKey;
        return $this->save();
    }

    public function disableUserTwoFactor($userID) {
        //user model must be explicitly called prior calling the enable function
        if (!$this->find($userID)) return 'User ID specified not valid!';
        $this->userUse2FactorAuthentication = 0;
        $this->user2FactorAuthenticationPrivateKey = '';
        return $this->save();
    }

     # Below methods were Set of Flags in users model
    # When parameter is set to true, the attribute will be modified to value representing true
    # otherwise return the current attribute value
    public function isTwoFactorEnabled(bool $setValueToTrue = false) {
        $this->userUse2FactorAuthentication = $setValueToTrue ? 1 : $this->userUse2FactorAuthentication ;
        return $this->userUse2FactorAuthentication == 1;
    }

    /**
     * Get the role that belongs to the user
     */
    public function role() {
        return $this->belongsTo(Role::class, 'role_id', 'id');
    }

    /**
     * Get the branch that belongs to the user
     */


    public function warehouses() {
        return $this->belongsToMany(WmWarehouse::class, 'wm_userwarehouse', 'user_id', 'warehouse_id');
    }

    public function getDaysRemainingAttribute()
    {
        if (!$this->tenure || !$this->user_date || $this->tenure <= 0) {
            return null;
        }

        $expiryDate = \Carbon\Carbon::parse($this->user_date)->addDays($this->tenure);
        $today = \Carbon\Carbon::today();

        return $today->diffInDays($expiryDate, false);
    }

    // Add method to check if account is expired
    public function getIsExpiredAttribute()
    {
        $daysRemaining = $this->days_remaining;
        return $daysRemaining !== null && $daysRemaining < 0;
    }

    // Add method to check if warning is needed
    public function getNeedsTenureWarningAttribute()
    {
        $daysRemaining = $this->days_remaining;
        return $daysRemaining !== null && $daysRemaining <= 7 && $daysRemaining >= 0;
    }


}
