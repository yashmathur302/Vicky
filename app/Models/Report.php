<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Report extends Model
{
    use HasFactory;

    public const SOURCE_EMAIL    = 'email';
    public const SOURCE_FRONTEND = 'frontend';
    public const STATUS_PENDING  = 'pending';

    public const CONTEXT_PASSWORD_RESET_REQUEST = 'password_reset_request';
    public const CONTEXT_PASSWORD_RESET_SUCCESS = 'password_reset_success';
    public const CONTEXT_EMAIL_VERIFICATION     = 'email_verification';
    public const CONTEXT_VERIFICATION_REMINDER  = 'verification_reminder';
    public const CONTEXT_EMAIL_VERIFIED         = 'email_verified';
    public const CONTEXT_ACCOUNT_BANNED         = 'account_banned';
    public const CONTEXT_ACCOUNT_LOCKED         = 'account_locked';

    public const ALLOWED_SOURCES = [
        self::SOURCE_EMAIL,
        self::SOURCE_FRONTEND,
    ];

    public const ALLOWED_EMAIL_CONTEXTS = [
        self::CONTEXT_PASSWORD_RESET_REQUEST,
        self::CONTEXT_PASSWORD_RESET_SUCCESS,
        self::CONTEXT_EMAIL_VERIFICATION,
        self::CONTEXT_VERIFICATION_REMINDER,
        self::CONTEXT_EMAIL_VERIFIED,
        self::CONTEXT_ACCOUNT_BANNED,
    ];

    protected $table = 'reports';

    protected $fillable = [
        'reporter_user_id',
        'reported_user_id',
        'source',
        'report_context',
        'post_id',
        'comment_id',
        'reported_group_id',
        'reported_page_id',
        'reported_event_id',
        'reported_blog_id',
        'reason',
        'status',
    ];

    /*
    |--------------------------------------------------------------------------
    | Relationships
    |--------------------------------------------------------------------------
    */

    /**
     * The user who submitted the report (Reporter).
     */
    public function reporter()
    {
        return $this->belongsTo(User::class, 'reporter_user_id');
    }

    /**
     * The user who is being reported (if applicable).
     */
    public function reportedUser()
    {
        return $this->belongsTo(User::class, 'reported_user_id');
    }

    /**
     * The post being reported (if applicable).
     */
    public function post()
    {
        return $this->belongsTo(Post::class, 'post_id');
    }

    /**
     * The comment being reported (if applicable).
     */
    public function comment()
    {
        return $this->belongsTo(PostComment::class, 'comment_id');
    }

    /**
     * The group being reported (if applicable).
     */
    public function reportedGroup()
    {
        return $this->belongsTo(Group::class, 'reported_group_id');
    }

    /**
     * The page being reported (if applicable).
     */
    public function reportedPage()
    {
        return $this->belongsTo(Page::class, 'reported_page_id');
    }

    /**
     * The event being reported (if applicable).
     */
    public function reportedEvent()
    {
        return $this->belongsTo(Event::class, 'reported_event_id');
    }

    /**
     * The blog being reported (if applicable).
     */
    public function reportedBlog()
    {
        return $this->belongsTo(Blog::class, 'reported_blog_id');
    }
}