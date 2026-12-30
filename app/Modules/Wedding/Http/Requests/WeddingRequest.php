<?php

declare(strict_types=1);

namespace App\Modules\Wedding\Http\Requests;

use App\Modules\Wedding\Services\WeddingFields;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class WeddingRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->routeIs('wedding.rsvp') || (bool) $this->user()?->is_active;
    }

    protected function prepareForValidation(): void
    {
        // Multipart forms omit the album metadata when both optional fields are blank.
        if ($this->input('action') === 'item' && $this->input('kind') === 'album' && $this->hasFile('file') && $this->missing('data')) {
            $this->merge(['data' => ['url' => null, 'date' => null]]);
        }
    }

    public function rules(): array
    {
        if ($this->routeIs('wedding.rsvp')) {
            return ['attending' => 'required|integer|min:0|max:10000', 'wish' => 'nullable|string|max:500'];
        }
        $action = $this->input('action');
        $name = ['name' => 'required|string|max:120'];
        $id = ['id' => 'required|integer|min:1'];
        $reason = ['reason' => 'required|string|max:240'];
        $kind = is_string($this->input('kind')) ? $this->input('kind') : '';
        $templates = WeddingFields::templates();
        $items = WeddingFields::items();
        $required = $this->route('wedding') ? ['revision' => 'required|integer|min:1'] : [];

        return $required + ['action' => 'required|string'] + match ($action) {
            'settings' => ['team_limit' => 'required|integer|min:1|max:500', 'creation' => 'required|boolean', 'registration' => 'required|boolean', 'publishing' => 'required|boolean', 'reminders' => 'required|boolean'],
            'ticket' => ['message' => 'required|string|max:1500'],
            'reply' => $id + ['reply' => 'required|string|max:1500'],
            'template' => $name + ['id' => 'nullable|integer|min:1', 'version' => 'required_with:id|integer', 'kind' => ['required', Rule::in(array_keys($templates))], 'active' => 'required|boolean', 'is_default' => 'nullable|boolean'] + WeddingFields::rules($templates[$kind] ?? []),
            'moderate' => ['wedding' => 'required|uuid', 'suspend' => 'required|boolean'] + $reason,
            'verify' => $id + ['status' => 'required|in:approved,rejected,suspended'] + $reason,
            'register' => $name + ['kind' => 'required|in:wo,vendor'] + WeddingFields::rules(WeddingFields::business()),
            'offer' => $id + ['price' => 'required|integer|between:0,999999999999', 'offer' => 'required|string|max:1800'],
            'request' => $id + ['date' => 'required|date_format:Y-m-d', 'message' => 'required|string|max:1500'],
            'book','decline','reject','remove','restoreItem','revoke','resetPass' => $id,
            'accept','refuse' => [],
            'create','profile' => $name + ['package' => 'nullable|integer|min:0'] + WeddingFields::rules(WeddingFields::profile()),
            'status' => ['status' => 'required|in:planning,ready,live,completed,postponed,cancelled,archive,restore'],
            'publish' => ['published' => 'required|boolean', 'slug' => 'required|string|max:80|regex:/^[a-z0-9]+(?:-[a-z0-9]+)*$/'],
            'invite' => ['email' => 'required|email|max:180', 'role' => 'required|in:partner,wo,gate,family,vendor', 'scope' => 'nullable|required_if:role,gate,family,vendor|string|max:120'],
            'guestImport' => ['rows' => 'required|array|min:1|max:300', 'rows.*' => 'array:name,session,quota,seat,group,contact', 'rows.*.name' => 'required|string|max:120', 'rows.*.session' => 'required|string|max:120', 'rows.*.quota' => 'required|integer|between:1,10000', 'rows.*.seat' => 'nullable|string|max:100', 'rows.*.group' => 'nullable|string|max:120', 'rows.*.contact' => 'nullable|string|max:100'],
            'scenario' => $name + ['amount' => 'required|integer|between:1,999999999999'],
            'products' => ['rows' => 'required|array|min:1|max:200', 'rows.*' => 'array:name,category,price,qty,url,affiliate,store', 'rows.*.name' => 'required|string|max:120', 'rows.*.category' => 'required|string|max:150', 'rows.*.price' => 'required|integer|between:0,999999999999', 'rows.*.qty' => 'required|integer|between:1,10000', 'rows.*.store' => 'nullable|string|max:150', 'rows.*.url' => WeddingFields::rules(['url' => ['Link', 'url']])['data.url'], 'rows.*.affiliate' => 'required|boolean'],
            'gifts' => ['ids' => 'required|array|min:1|max:300', 'ids.*' => 'integer|distinct|min:1'],
            'item' => $name + ['id' => 'nullable|integer|min:1', 'kind' => ['required', Rule::in(array_keys($items))], 'file' => 'nullable|file|mimes:jpg,jpeg,png,webp,pdf|max:5120'] + WeddingFields::rules($items[$kind] ?? []),
            'checkin' => ['pass' => 'required|string|size:40', 'count' => 'required|integer|min:0|max:10000', 'souvenir' => 'nullable|boolean'],
            'control' => $id + ['mode' => 'required|in:start,pause,finish,skip,reset'],
            default => ['action' => 'prohibited']
        };
    }
}
