<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class Blog extends Model
{
    public const UPLOAD_DIR = 'upload/blogs';

    protected $table = 'blogs';
    protected $primaryKey = 'blog_id';

    protected $fillable = [
        'title', 'slug', 'category', 'featured_image', 'description', 'content',
        'author_name', 'author_designation', 'tags', 'read_minutes',
        'meta_title', 'meta_description', 'is_published', 'published_at',
        'isDelete', 'created_by', 'strIP',
    ];

    protected $casts = [
        'is_published' => 'integer',
        'isDelete' => 'integer',
        'read_minutes' => 'integer',
        'published_at' => 'datetime',
    ];

    public function scopeNotDeleted($query)
    {
        return $query->where('isDelete', 0);
    }

    /** Published posts whose publish date has been reached, newest first. */
    public function scopePublished($query)
    {
        return $query->notDeleted()
            ->where('is_published', 1)
            ->where(function ($q) {
                $q->whereNull('published_at')->orWhere('published_at', '<=', now());
            })
            ->orderByDesc('published_at')
            ->orderByDesc('blog_id');
    }

    public function getImageUrlAttribute(): ?string
    {
        return $this->featured_image ? asset(self::UPLOAD_DIR . '/' . $this->featured_image) : null;
    }

    public function getTagListAttribute(): array
    {
        return array_values(array_filter(array_map('trim', explode(',', (string) $this->tags))));
    }

    public function getCategoryKeyAttribute(): string
    {
        return Str::slug($this->category ?: 'general');
    }

    /** Minutes to read: stored value, or estimated at 200 words per minute. */
    public function getReadingTimeAttribute(): int
    {
        if ($this->read_minutes) {
            return $this->read_minutes;
        }

        return max(1, (int) ceil(str_word_count(strip_tags((string) $this->content)) / 200));
    }

    /** Placeholder cover art (1-6) used by the website when no featured image is uploaded. */
    public function getArtNumberAttribute(): int
    {
        return ($this->blog_id % 6) + 1;
    }

    public function getExcerptAttribute(): string
    {
        return $this->description ?: Str::limit(trim(preg_replace('/\s+/', ' ', strip_tags((string) $this->content))), 180);
    }

    /** Shape used by the website blog widgets (js/main.js). */
    public function toWebsiteArray(): array
    {
        return [
            'slug' => $this->slug,
            'url' => route('website.blog.show', $this->slug),
            'cat' => $this->category_key,
            'catLabel' => $this->category ?: 'General',
            'art' => $this->art_number,
            'img' => $this->image_url,
            'title' => $this->title,
            'excerpt' => $this->excerpt,
            'author' => $this->author_name ?: 'Salexo Team',
            'role' => (string) $this->author_designation,
            'read' => $this->reading_time,
            'date' => optional($this->published_at ?: $this->created_at)->format('M j, Y'),
            'tags' => $this->tag_list,
        ];
    }
}
