<?php


namespace Core\Adapters;


interface Service
{
    public function process(array $form, array $rules): Service;

    public function isValid(): bool;

    public function getError(): string;

    public function addForm(array $form): Service;

}