<?php

namespace Tests\Feature;

use App\Support\CompanyProfile;
use Illuminate\Support\Facades\Config;
use Tests\TestCase;

class CompanyProfileTest extends TestCase
{
    public function test_company_profile_is_incomplete_when_any_required_field_is_empty(): void
    {
        foreach (CompanyProfile::REQUIRED_FIELDS as $field) {
            Config::set("company.{$field}", '');
        }

        $this->assertFalse(CompanyProfile::isComplete());
        $this->assertSame(CompanyProfile::REQUIRED_FIELDS, CompanyProfile::missingFields());
    }

    public function test_company_profile_is_complete_when_all_required_fields_are_filled(): void
    {
        Config::set('company', [
            'name' => 'PT Equityworld Futures',
            'branch' => 'Cabang Surabaya',
            'address' => 'Jl. Contoh No. 1, Surabaya',
            'phone' => '031-0000000',
            'email' => 'hrd@example.test',
            'letter_city' => 'Surabaya',
            'signatory_name' => 'Nama Penandatangan',
            'signatory_title' => 'Kepala Cabang',
        ]);

        $this->assertTrue(CompanyProfile::isComplete());
        $this->assertSame([], CompanyProfile::missingFields());
        $this->assertSame('Surabaya', CompanyProfile::get('letter_city'));
    }

    public function test_whitespace_only_value_is_treated_as_missing(): void
    {
        Config::set('company', [
            'name' => 'PT Equityworld Futures',
            'branch' => 'Cabang Surabaya',
            'address' => '   ',
            'phone' => '031-0000000',
            'email' => 'hrd@example.test',
            'letter_city' => 'Surabaya',
            'signatory_name' => 'Nama Penandatangan',
            'signatory_title' => 'Kepala Cabang',
        ]);

        $this->assertFalse(CompanyProfile::isComplete());
        $this->assertSame(['address'], CompanyProfile::missingFields());
    }
}
