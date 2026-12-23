<?php

namespace CrmSaas\Leads;

/** Fixed option lists for the Phase 1 premium Lead Form (not yet customizable per workspace). */
class LeadFormOptions
{
    /** @return array<string,string> slug => Bengali label */
    public static function interestLevels(): array
    {
        return [
            'low' => 'কম',
            'medium' => 'মাঝারি',
            'high' => 'বেশি',
        ];
    }

    /** @return array<string,string> slug => Bengali label */
    public static function priorities(): array
    {
        return [
            'low' => 'নিম্ন',
            'medium' => 'মাঝারি',
            'high' => 'উচ্চ',
            'urgent' => 'জরুরি',
        ];
    }

    /** @return array<string,string> slug => Bengali label */
    public static function paymentMethods(): array
    {
        return [
            'cash' => 'ক্যাশ',
            'bkash' => 'বিকাশ',
            'nagad' => 'নগদ',
            'bank' => 'ব্যাংক ট্রান্সফার',
            'card' => 'কার্ড',
            'other' => 'অন্যান্য',
        ];
    }

    /** @return array<string,string> slug => Bengali label */
    public static function paymentStatuses(): array
    {
        return [
            'unpaid' => 'অপরিশোধিত',
            'partial' => 'আংশিক পরিশোধিত',
            'paid' => 'সম্পূর্ণ পরিশোধিত',
        ];
    }
}
