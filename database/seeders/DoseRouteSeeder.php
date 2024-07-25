<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class DoseRouteSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        DB::table('dose_routes')->insert(
            [
                [
                    'name' => 'Oral (PO)',
                    'createdby' => 1,
                    'ownercompany' => 1
                ],
                [
                    'name' => 'Intravenous (IV)',
                    'createdby' => 1,
                    'ownercompany' => 1
                ],
                [
                    'name' => 'Intramuscular (IM)',
                    'createdby' => 1,
                    'ownercompany' => 1
                ],
                [
                    'name' => 'Intracerebroventricular (ICV)',
                    'createdby' => 1,
                    'ownercompany' => 1
                ],
                [
                    'name' => 'Intrathecal (IT)',
                    'createdby' => 1,
                    'ownercompany' => 1
                ],
                [
                    'name' => 'Subcutaneous (SC)',
                    'createdby' => 1,
                    'ownercompany' => 1
                ],
                [
                    'name' => 'Transdermal',
                    'createdby' => 1,
                    'ownercompany' => 1
                ],
                [
                    'name' => 'Sublingual (SL)',
                    'createdby' => 1,
                    'ownercompany' => 1
                ],
                [
                    'name' => 'Buccal',
                    'createdby' => 1,
                    'ownercompany' => 1
                ],
                [
                    'name' => 'Inhalation',
                    'createdby' => 1,
                    'ownercompany' => 1
                ],
                [
                    'name' => 'Rectal',
                    'createdby' => 1,
                    'ownercompany' => 1
                ],
                [
                    'name' => 'Topical',
                    'createdby' => 1,
                    'ownercompany' => 1
                ],
                [
                    'name' => 'Intranasal',
                    'createdby' => 1,
                    'ownercompany' => 1
                ],
                [
                    'name' => 'Ophthalmic',
                    'createdby' => 1,
                    'ownercompany' => 1
                ],
                [
                    'name' => 'Otic',
                    'createdby' => 1,
                    'ownercompany' => 1
                ],
            ]
        );
    }
}
