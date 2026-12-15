<?php

namespace Tests\Feature;

use Tests\TestCase;

class SupplierWorkspaceGuestTest extends TestCase
{
    public function test_guest_cannot_read_quantity_movements(): void
    {
        $id = '01ARZ3NDEKTSV4RRFFQ69G5FAV';

        $this->getJson(
            "/api/v1/supplier-workspace/products/{$id}/movements"
        )->assertUnauthorized();
    }

    public function test_guest_cannot_read_catalog_mapping(): void
    {
        $this->getJson(
            '/api/v1/supplier-workspace/catalog?search=seed'
        )->assertUnauthorized();
    }

    public function test_guest_cannot_read_purchase_order_details(): void
    {
        $id = '01ARZ3NDEKTSV4RRFFQ69G5FAV';

        $this->getJson(
            "/api/v1/supplier-workspace/purchase-orders/{$id}"
        )->assertUnauthorized();
    }

    public function test_guest_cannot_read_order_response(): void
    {
        $id = '01ARZ3NDEKTSV4RRFFQ69G5FAV';

        $this->getJson(
            "/api/v1/supplier-workspace/purchase-orders/{$id}/response"
        )->assertUnauthorized();
    }

    public function test_guest_cannot_submit_order_response(): void
    {
        $id = '01ARZ3NDEKTSV4RRFFQ69G5FAV';

        $this->postJson(
            "/api/v1/supplier-workspace/purchase-orders/{$id}/response",
            ['status' => 'accepted']
        )->assertUnauthorized();
    }

    public function test_guest_cannot_read_supplier_products(): void
    {
        $this->getJson('/api/v1/supplier-workspace/products')
            ->assertUnauthorized();
    }

    public function test_guest_cannot_read_purchase_orders(): void
    {
        $this->getJson('/api/v1/supplier-workspace/purchase-orders')
            ->assertUnauthorized();
    }

    public function test_guest_cannot_read_references(): void
    {
        $this->getJson('/api/v1/supplier-workspace/references')
            ->assertUnauthorized();
    }

    public function test_guest_cannot_create_supplier_product(): void
    {
        $this->postJson('/api/v1/supplier-workspace/products', [])
            ->assertUnauthorized();
    }

    public function test_guest_cannot_update_supplier_product(): void
    {
        $id = '01ARZ3NDEKTSV4RRFFQ69G5FAV';

        $this->patchJson(
            "/api/v1/supplier-workspace/products/{$id}",
            []
        )->assertUnauthorized();
    }

    public function test_guest_cannot_archive_supplier_product(): void
    {
        $id = '01ARZ3NDEKTSV4RRFFQ69G5FAV';

        $this->postJson(
            "/api/v1/supplier-workspace/products/{$id}/archive",
            []
        )->assertUnauthorized();
    }
}