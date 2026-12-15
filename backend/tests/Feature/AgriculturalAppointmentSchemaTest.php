<?php

namespace Tests\Feature;

use App\Modules\Services\Models\AgriculturalServiceAppointment;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class AgriculturalAppointmentSchemaTest extends TestCase
{
    public function test_appointment_table_exists(): void
    {
        $this->assertTrue(
            Schema::hasTable('agricultural_service_appointments')
        );
    }

    public function test_required_columns_exist(): void
    {
        $this->assertTrue(Schema::hasColumns(
            'agricultural_service_appointments',
            [
                'id',
                'public_id',
                'agricultural_service_request_id',
                'expert_user_id',
                'created_by_user_id',
                'consultation_mode',
                'starts_at',
                'ends_at',
                'status',
                'responded_at',
                'cancelled_at',
                'completed_at',
            ]
        ));
    }

    public function test_foreign_keys_exist(): void
    {
        $keys = collect(
            Schema::getForeignKeys(
                'agricultural_service_appointments'
            )
        );

        foreach ([
            'agricultural_service_request_id',
            'expert_user_id',
            'created_by_user_id',
        ] as $column) {
            $this->assertTrue(
                $keys->contains(
                    fn ($key) => in_array($column, $key['columns'], true)
                )
            );
        }
    }

    public function test_schedule_index_exists(): void
    {
        $indexes = collect(
            Schema::getIndexes(
                'agricultural_service_appointments'
            )
        );

        $this->assertTrue(
            $indexes->contains(
                fn ($index) =>
                    $index['name'] === 'asa_expert_schedule_idx'
            )
        );
    }

    public function test_internal_identifiers_are_hidden(): void
    {
        $model = new AgriculturalServiceAppointment([
            'expert_user_id' => 1,
            'created_by_user_id' => 2,
            'agricultural_service_request_id' => 3,
            'status' => 'proposed',
        ]);

        $data = $model->toArray();

        $this->assertArrayNotHasKey('expert_user_id', $data);
        $this->assertArrayNotHasKey('created_by_user_id', $data);
        $this->assertArrayNotHasKey('agricultural_service_request_id', $data);
        $this->assertSame('proposed', $data['status']);
    }
}