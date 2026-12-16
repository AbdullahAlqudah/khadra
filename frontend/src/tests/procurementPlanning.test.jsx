import { QueryClient, QueryClientProvider } from "@tanstack/react-query";
import { render, screen, waitFor } from "@testing-library/react";
import userEvent from "@testing-library/user-event";
import { expect, it, vi } from "vitest";
import ProcurementPlanningPanel from "../components/admin/ProcurementPlanningPanel";
import { procurementService } from "../services/procurementService";

vi.mock("react-i18next", () => ({
    useTranslation: () => ({ i18n: { language: "en" } }),
}));

vi.mock("../services/procurementService", () => ({
    procurementService: { read: vi.fn(), write: vi.fn() },
}));

it("calculates replenishment and creates a reviewed purchase request draft", async () => {
    procurementService.read.mockImplementation(async (_, path) => {
        if (path === "options") {
            return {
                warehouses: [{ id: 1, name_en: "Main warehouse", code: "MAIN" }],
                variants: [{ id: 2, name_en: "Olive", sku: "OL" }],
            };
        }

        return {
            stock: { eligible_milli: 1000, expired_milli: 500 },
            variant: { unit: "pc" },
            incoming_milli: 0,
            draft_orders_milli: 0,
            open_requests_milli: 0,
            projected_milli: 1000,
            recommended_milli: 4000,
            can_create_draft: true,
            reason: "replenishment_required",
        };
    });

    procurementService.write.mockResolvedValue({
        request: { public_id: "REQUEST-1" },
    });

    const onDraft = vi.fn();
    const user = userEvent.setup();

    render(
        <QueryClientProvider client={new QueryClient()}>
            <ProcurementPlanningPanel
                organization="ORG"
                canPlan
                ar={false}
                onDraft={onDraft}
            />
        </QueryClientProvider>
    );

    await user.click(screen.getByRole("button", {
        name: "Plan replenishment",
    }));

    await screen.findByRole("option", { name: /Main warehouse/ });

    await user.selectOptions(screen.getByLabelText("Warehouse"), "1");
    await user.selectOptions(screen.getByLabelText("Variant"), "2");

    await user.type(screen.getByLabelText("Reorder trigger"), "2");
    await user.type(screen.getByLabelText("Target stock"), "5");

    await user.click(screen.getByRole("button", {
        name: "Calculate requirement",
    }));

    const create = await screen.findByRole("button", {
        name: "Create purchase request draft",
    });

    await user.click(create);

    await waitFor(() => expect(procurementService.write)
        .toHaveBeenCalledWith("ORG", "replenishment-drafts", {
            warehouse_id: 1,
            product_variant_id: 2,
            trigger_milli: 2000,
            target_milli: 5000,
            expected_quantity_milli: 4000,
        }));

    await waitFor(() => expect(onDraft).toHaveBeenCalledWith("REQUEST-1"));
});

it("hides replenishment controls without the required permissions", () => {
    render(
        <QueryClientProvider client={new QueryClient()}>
            <ProcurementPlanningPanel
                organization="ORG"
                canPlan={false}
                ar={false}
                onDraft={vi.fn()}
            />
        </QueryClientProvider>
    );

    expect(screen.queryByRole("button", {
        name: "Plan replenishment",
    })).not.toBeInTheDocument();

    expect(screen.getByRole("button", {
        name: "Supplier performance",
    })).toBeInTheDocument();
});

it("loads a saved policy and binds its version to the preview", async () => {
    const policy = {
        public_id: "POLICY-1",
        warehouse_id: 1,
        warehouse_name_en: "Main warehouse",
        warehouse_code: "MAIN",
        product_variant_id: 2,
        variant_name_en: "Olive",
        sku: "OL",
        trigger_milli: 2000,
        target_milli: 5000,
        version: 3,
        is_active: 1,
        unit: "pc",
    };

    procurementService.read.mockImplementation(async (_, path) => {
        if (path === "options") {
            return { warehouses: [], variants: [] };
        }

        if (path === "reorder-policies") {
            return { data: [policy], current_page: 1, last_page: 1 };
        }

        return {
            stock: { eligible_milli: 0, expired_milli: 0 },
            variant: { unit: "pc" },
            incoming_milli: 0,
            draft_orders_milli: 0,
            open_requests_milli: 0,
            projected_milli: 0,
            recommended_milli: 5000,
            can_create_draft: true,
            reason: "replenishment_required",
        };
    });

    const user = userEvent.setup();

    render(
        <QueryClientProvider client={new QueryClient()}>
            <ProcurementPlanningPanel
                organization="ORG"
                canPlan
                canManagePolicies
                ar={false}
                onDraft={vi.fn()}
            />
        </QueryClientProvider>
    );

    await user.click(screen.getByRole("button", {
        name: "Plan replenishment",
    }));

    await user.click(await screen.findByRole("button", {
        name: "Load policy",
    }));

    await user.click(screen.getByRole("button", {
        name: "Calculate requirement",
    }));

    await waitFor(() => expect(procurementService.read)
        .toHaveBeenCalledWith("ORG", "replenishment-plan", {
            warehouse_id: 1,
            product_variant_id: 2,
            trigger_milli: 2000,
            target_milli: 5000,
            policy_public_id: "POLICY-1",
            policy_version: 3,
        }));
});
