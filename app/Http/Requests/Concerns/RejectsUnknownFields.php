<?php

namespace App\Http\Requests\Concerns;

use Illuminate\Validation\Validator;

trait RejectsUnknownFields
{
    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator): void {
            $allowed = $this->allowedTopLevelFields();
            $submitted = array_keys($this->all());

            foreach ($submitted as $key) {
                if (! in_array($key, $allowed, true)) {
                    $validator->errors()->add($key, "The [{$key}] field is not allowed.");
                }
            }
        });
    }

    /**
     * @return list<string>
     */
    private function allowedTopLevelFields(): array
    {
        $keys = [];

        if (! $this->is('api/*')) {
            $keys['_token'] = true;
            $keys['_method'] = true;
        }

        foreach (array_keys($this->rules()) as $ruleKey) {
            $root = explode('.', (string) $ruleKey)[0];
            $rulesForKey = $this->rules()[$ruleKey] ?? [];
            $isProhibited = is_array($rulesForKey)
                ? in_array('prohibited', $rulesForKey, true)
                : str_contains((string) $rulesForKey, 'prohibited');

            if (! $isProhibited) {
                $keys[$root] = true;
            }
        }

        return array_keys($keys);
    }
}
