<?php

namespace Omnipay\Bancard\Message;

use Omnipay\Common\Message\AbstractResponse;

class Response extends AbstractResponse
{
    /**
     * Check whether the operation succeeded.
     */
    public function isSuccessful(): bool
    {
        return $this->hasSuccessStatus();
    }

    /**
     * Check whether Bancard processed the request, which for payments does not mean it was approved.
     */
    protected function hasSuccessStatus(): bool
    {
        return ($this->data['status'] ?? null) === 'success';
    }

    /**
     * Get the description of Bancard's first message.
     */
    public function getMessage(): ?string
    {
        if (isset($this->data['messages'])) {
            $messages = $this->data['messages'];
            if (is_array($messages) && count($messages) > 0) {
                $first = $messages[0];
                if (is_array($first)) {
                    return $first['dsc'] ?? $first['description'] ?? json_encode($first);
                }
                return (string) $first;
            }
        }

        return null;
    }

    /**
     * Get the key of Bancard's first message (e.g. "InvalidOperationError").
     */
    public function getCode(): ?string
    {
        if (isset($this->data['messages'][0]['key'])) {
            return (string) $this->data['messages'][0]['key'];
        }

        return null;
    }

    /**
     * Get the process ID that identifies the form to complete.
     */
    public function getProcessId(): ?string
    {
        return $this->data['process_id'] ?? null;
    }
}
