<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class WorkflowRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'name' => 'required|string|max:255',
            'description' => 'nullable|string|max:1000',
            
            'definition' => 'required|array',
            'definition.steps' => 'required|array|min:1',
            'definition.edges' => 'present|array',

            'definition.steps.*.id' => 'required|string|distinct',
            'definition.steps.*.name' => 'required|string',
            'definition.steps.*.type' => 'required|in:http_call,conditional_branch,delay_wait,script_execution',
            'definition.steps.*.config' => 'required|array',

            'definition.steps.*.config.method' => 'required_if:definition.steps.*.type,http_call|in:GET,POST,PUT,DELETE,PATCH',
            'definition.steps.*.config.url' => 'required_if:definition.steps.*.type,http_call|string',
            'definition.steps.*.config.headers'   => 'nullable|array',
            'definition.steps.*.config.headers.*' => 'nullable|string',
            'definition.steps.*.config.body'      => 'nullable|array',
            'definition.steps.*.config.body.*'    => 'nullable|string',
        
            'definition.steps.*.config.max_retries' => 'nullable|integer|min:0',
            'definition.steps.*.config.retry_delay' => 'nullable|integer|min:1',

            'definition.steps.*.config.variable' => 'required_if:definition.steps.*.type,conditional_branch|string',
            'definition.steps.*.config.operator' => 'required_if:definition.steps.*.type,conditional_branch|in:==,!=,>,<,>=,<=,contains',
            'definition.steps.*.config.value' => 'required_if:definition.steps.*.type,conditional_branch',

            'definition.steps.*.config.duration' => 'required_if:definition.steps.*.type,delay_wait|integer|min:1',
            'definition.steps.*.config.unit' => 'required_if:definition.steps.*.type,delay_wait|in:minutes,hours,days,weeks',

            'definition.steps.*.config.script' => 'required_if:definition.steps.*.type,script_execution|string',

            'definition.edges.*.from' => 'required|string',
            'definition.edges.*.to' => 'required|string',
        ];
    }
}
