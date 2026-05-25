<?php
declare(strict_types=1);

namespace Core\Http;

use Core\Result;
use Valitron\Validator;

/**
 * Thin wrapper around Valitron that returns a Result instead of a bool.
 *
 * Centralises validation so Actions stay thin and every validated field gets
 * the same error-formatting treatment.
 *
 * Rule format (Valitron native):
 *   'field_name' => [
 *       ['required'],
 *       ['lengthMax', 255],
 *       ['regex', '/^[a-z0-9-]+$/'],
 *   ]
 *
 * Usage in an Action or Service:
 *
 *   $result = RequestValidator::validate($body, [
 *       'name'  => [['required'], ['lengthMax', 200]],
 *       'price' => [['required'], ['numeric'], ['min', 0.01]],
 *   ], [
 *       'name'  => 'Product name',
 *       'price' => 'Price (ZAR)',
 *   ]);
 *
 *   if ($result->isFail()) {
 *       // $result->errors() returns string[]
 *   }
 *
 *   // On success $result->value contains the original $data array.
 */
final class RequestValidator
{
    /**
     * Validate $data against $rules.
     *
     * @param array<string,mixed>                  $data    Raw input (e.g. parsed POST body).
     * @param array<string, array<int,array>>      $rules   Field => [[ruleName, …params], …].
     * @param array<string,string>                 $labels  Human-readable field labels for messages.
     *
     * @return Result  ok($data) on success; fail(string[]) on failure.
     */
    public static function validate(array $data, array $rules, array $labels = []): Result
    {
        $v = new Validator($data);

        foreach ($rules as $field => $fieldRules) {
            foreach ($fieldRules as $rule) {
                $ruleName = array_shift($rule);          // first element is the rule name
                $v->rule($ruleName, $field, ...$rule);   // remaining elements are params
            }
        }

        if (!empty($labels)) {
            $v->labels($labels);
        }

        if ($v->validate()) {
            return Result::ok($data);
        }

        // Flatten the nested field → [messages] structure into a plain list.
        $errors = [];
        foreach ($v->errors() as $fieldErrors) {
            foreach ($fieldErrors as $message) {
                $errors[] = $message;
            }
        }

        return Result::fail($errors);
    }
}
