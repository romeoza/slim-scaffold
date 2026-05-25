<?php


namespace Core\Action;


class Validator
{
    public array $errors;

    /**
     * Validate form values
     * @param array $form
     * @param array $rules
     * @return $this
     */
    public function test(array $form, array $rules): Validator {
        $v = new \Valitron\Validator($form);
        $v->rules($rules);
        if (!$v->validate()) $this->errors = $v->errors();
        return $this;
    }

    /**
     * Is submitted values valid
     *
     * @return bool
     */
    public function isValid(): bool {
        return empty($this->errors);
    }

    /**
     * Retrieve first error.
     *
     * @return string
     */
    public function first(): string {
        $er = '';
        if (!empty($this->errors)){
            foreach ($this->errors as $err){
                $er = $err[0];
            }
        }
        return $er;
    }

}