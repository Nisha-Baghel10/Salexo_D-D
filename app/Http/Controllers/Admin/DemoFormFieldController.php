<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\DemoFormField;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

/**
 * Super Admin: fields of the website "Request a Demo" popup.
 * Name, email and mobile are always shown and required (OTP + contact).
 * Clinic name and message can be hidden or made optional/required.
 * Extra custom fields can be added; their values are stored in demo_requests.extra_fields.
 */
class DemoFormFieldController extends Controller
{
    public function index()
    {
        return view('admin.demo_requests.fields', [
            'fields' => DemoFormField::orderBy('sort_order')->orderBy('id')->get(),
            'types' => DemoFormField::TYPES,
        ]);
    }

    public function store(Request $request)
    {
        $data = $this->validated($request);
        $key = Str::slug($data['label'], '_');
        $base = $key = 'custom_' . ($key ?: 'field');
        $i = 1;
        while (in_array($key, DemoFormField::SYSTEM_FIELDS, true) || DemoFormField::where('field_key', $key)->exists()) {
            $key = $base . '_' . (++$i);
        }

        DemoFormField::create($data + ['field_key' => mb_substr($key, 0, 50), 'is_system' => 0]);

        return back()->with('success', 'Field "' . $data['label'] . '" added to the demo form.');
    }

    public function update(Request $request, DemoFormField $field)
    {
        $data = $this->validated($request, $field);

        if ($field->isLocked()) {
            // Core contact fields: only wording and order can change.
            $data = array_intersect_key($data, array_flip(['label', 'placeholder', 'sort_order', 'max_length']));
        } elseif ($field->is_system) {
            unset($data['type'], $data['options']);
        }

        $field->update($data);

        return back()->with('success', 'Field "' . $field->label . '" updated.');
    }

    public function destroy(DemoFormField $field)
    {
        if ($field->is_system) {
            return back()->with('error', 'Built-in fields cannot be deleted. Switch them off instead.');
        }

        $field->delete();

        return back()->with('success', 'Field deleted. Values already submitted stay with each request.');
    }

    private function validated(Request $request, ?DemoFormField $field = null): array
    {
        $data = $request->validate([
            'label' => 'required|string|max:100',
            'type' => ['required', Rule::in(array_keys(DemoFormField::TYPES))],
            'placeholder' => 'nullable|string|max:150',
            'options' => 'nullable|required_if:type,select|string|max:2000',
            'is_required' => 'nullable|boolean',
            'is_active' => 'nullable|boolean',
            'max_length' => 'nullable|integer|min:1|max:2000',
            'sort_order' => 'nullable|integer|min:0|max:9999',
        ], ['options.required_if' => 'Add at least one option (one per line) for a dropdown.']);

        $data['is_required'] = $request->boolean('is_required') ? 1 : 0;
        $data['is_active'] = $request->boolean('is_active') ? 1 : 0;
        $data['sort_order'] = (int) ($data['sort_order'] ?? 0);

        return $data;
    }
}
