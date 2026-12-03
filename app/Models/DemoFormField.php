<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class DemoFormField extends Model
{
    /** Core fields stored in their own demo_requests column. */
    public const SYSTEM_FIELDS = ['name', 'email', 'mobile', 'clinic_name', 'message'];
    /** Core fields that can never be switched off (needed for OTP and contact). */
    public const LOCKED_FIELDS = ['name', 'email', 'mobile'];

    public const TYPES = [
        'text' => 'Text',
        'email' => 'Email',
        'tel' => 'Phone',
        'number' => 'Number',
        'textarea' => 'Long text',
        'select' => 'Dropdown',
    ];

    protected $table = 'demo_form_fields';

    protected $fillable = [
        'field_key', 'label', 'type', 'placeholder', 'options', 'is_required',
        'is_active', 'is_system', 'max_length', 'sort_order',
    ];

    protected $casts = [
        'is_required' => 'integer',
        'is_active' => 'integer',
        'is_system' => 'integer',
        'max_length' => 'integer',
        'sort_order' => 'integer',
    ];

    public function scopeActive($query)
    {
        return $query->where('is_active', 1)->orderBy('sort_order')->orderBy('id');
    }

    public function getOptionListAttribute(): array
    {
        return array_values(array_filter(array_map('trim', preg_split('/\r\n|\r|\n/', (string) $this->options))));
    }

    public function isLocked(): bool
    {
        return in_array($this->field_key, self::LOCKED_FIELDS, true);
    }

    /** Laravel validation rules for this field. */
    public function rules(): array
    {
        $rules = [($this->is_required || $this->isLocked()) ? 'required' : 'nullable'];

        switch ($this->field_key === 'mobile' ? 'mobile' : $this->type) {
            case 'mobile':
                $rules[] = 'regex:/^[6-9][0-9]{9}$/';
                break;
            case 'email':
                $rules[] = 'email:rfc';
                $rules[] = 'max:150';
                break;
            case 'tel':
                $rules[] = 'regex:/^[0-9+\-\s]{6,15}$/';
                break;
            case 'number':
                $rules[] = 'numeric';
                $rules[] = 'max:9999999';
                break;
            case 'select':
                $rules[] = 'in:' . implode(',', array_map(fn ($o) => str_replace(',', '\,', $o), $this->option_list));
                break;
            default:
                $rules[] = 'string';
                $rules[] = 'max:' . ($this->max_length ?: ($this->type === 'textarea' ? 1000 : 150));
        }

        return $rules;
    }

    /** Shape used by the popup (js/demo-request.js). */
    public function toWebsiteArray(): array
    {
        return [
            'key' => $this->field_key,
            'label' => $this->label,
            'type' => $this->field_key === 'mobile' ? 'mobile' : $this->type,
            'placeholder' => (string) $this->placeholder,
            'options' => $this->option_list,
            'required' => (bool) ($this->is_required || $this->isLocked()),
            'max' => $this->max_length ?: ($this->type === 'textarea' ? 1000 : 150),
        ];
    }
}
