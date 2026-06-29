<?php

namespace LBHurtado\XAction\Traits;

trait HasWorkflowActionDefaults
{
    public function intent(): ?string
    {
        return null;
    }

    public function description(): ?string
    {
        return null;
    }

    public function icon(): ?string
    {
        return null;
    }

    public function style(): ?string
    {
        return null;
    }

    public function audience(): ?string
    {
        return null;
    }

    public function expiresAt(): ?string
    {
        return null;
    }

    /**
     * @return array<string, mixed>
     */
    public function meta(): array
    {
        return [];
    }
}
