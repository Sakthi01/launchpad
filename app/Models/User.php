<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Tymon\JWTAuth\Contracts\JWTSubject;
class User extends Authenticatable implements JWTSubject
{
    use HasFactory, Notifiable;

    protected $table = 'tbl_jg_accesslist';
    public $timestamps = false;
    const CREATED_AT = 'created_datetime';
    const UPDATED_AT = 'modified_datetime';

    /*
     * signup_source - how the account was created.
     *
     * NULL is a normal signup: the customer registered themselves on the
     * website, or the row predates this column. Nothing writes NULL on
     * purpose, it is simply the default nobody overrides.
     *
     * 'purchase_link' is set by PurchaseLinkController@store for accounts
     * created from the sales direct-payment link. It records ORIGIN ONLY -
     * whether they have paid is read from license_type ('trial' = not yet,
     * 'purchase' = paid), which is the single place payment state lives.
     */
    public const SIGNUP_SOURCE_PURCHASE_LINK = 'purchase_link';

    protected $fillable = [
        'lead_source_id',
        'signup_source', // How the account was created - see SIGNUP_SOURCE_* above.
        'er_product_key',
        'ip_address',
        'customername',
        'first_name',
        'last_name',
        'profile_picture',
        'profile_picture_mime',
        'company',
        'company_phone',
        'email',
        'user_type',
        'license_type',
        'plan_version',
        'created_datetime',
        'modified_datetime',
        'job_title',
        'industry_preference',
        'companysize_preference',
        'license_expiry_datetime',
        'comments',
        'is_workspace_opened',
        'mail_verify', // Used to verify user email verification is success or not. If they successfully loggged in atleast one time it will be marked as 1
        'sales_order_ids',
        'is_otp_send_enabled',
        'client_info',
        'terms_version',
        'privacy_policy_version',
        'consent_accepted_at',
        'is_deactivated',
        'deactivated_datetime',
        'billing_info',
        'is_download_requested',
        'download_requested_at',
        'download_completed_at'
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];


    protected $casts = [
        'created_datetime' => 'datetime',
        'modified_datetime' => 'datetime',
        'license_expiry_datetime' => 'datetime',
        'download_requested_at' => 'datetime',
        'download_completed_at' => 'datetime'
    ];

    protected function casts(): array
    {
        return [
            'created_datetime' => 'datetime',
            'modified_datetime' => 'datetime',
            'license_expiry_datetime' => 'datetime'
        ];
    }

    public function getJWTIdentifier()
    {
        return $this->getKey();
    }

    public function getJWTCustomClaims()
    {
        return [];
    }
}

