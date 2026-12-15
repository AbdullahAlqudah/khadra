import ErpActionCenter from "./ErpActionCenter.jsx";
import { useState } from "react";
import { useTranslation } from "react-i18next";
import ErpReadinessPanel from "./ErpReadinessPanel";
import ErpOperationsPanel from "./ErpOperationsPanel";
import BatchAllocationPanel from "./BatchAllocationPanel";
import InventoryIntegrityPanel from "./InventoryIntegrityPanel";
import WorkforceIntegrityPanel from "./WorkforceIntegrityPanel";

const tabs = [
  ["overview", "ERP overview", "نظرة عامة"],
  ["operations", "Operations quality", "جودة العمليات"],
  ["inventory", "Inventory", "المخزون"],
  ["batches", "Batch allocations", "تخصيص الدفعات"],
  ["workforce", "Workforce", "الموارد البشرية"],
];

export default function ErpMonitoringWorkspace({ user }) {
  const { i18n } = useTranslation();
  const ar = i18n.language.startsWith("ar");
  const [active, setActive] = useState("overview");

  const userId = user?.public_id || user?.id;

  if (
    !userId
    || !Array.isArray(user?.roles)
    || !user.roles.includes("super_admin")
  ) {
    return null;
  }

  return (
    <section
      aria-label={ar ? "مراقبة أنظمة ERP" : "ERP monitoring"}
      className="space-y-4"
    >
      <div className="rounded-xl border bg-white p-4">
        <h2 className="text-lg font-semibold">
          {ar ? "مركز مراقبة العمليات" : "Operations monitoring center"}
        </h2>

        <p className="mt-1 text-sm text-gray-600">
          {ar
            ? "تقارير سلامة البيانات على مستوى المنصة"
            : "Platform-wide data integrity reports"}
        </p>

        <nav
          aria-label={ar ? "أقسام المراقبة" : "Monitoring sections"}
          className="mt-4 flex flex-wrap gap-2"
        >
          {tabs.map(([key, en, arabic]) => (
            <button
              key={key}
              type="button"
              aria-pressed={active === key}
              onClick={() => setActive(key)}
              className={`rounded-lg border px-4 py-2 text-sm ${
                active === key
                  ? "border-green-700 bg-green-700 text-white"
                  : "bg-white text-gray-700"
              }`}
            >
              {ar ? arabic : en}
            </button>
          ))}
        </nav>
      </div>

      {active === "overview" && (
        <ErpReadinessPanel key={userId} userId={userId} />
      )}

      {active === "operations" && (
        <>
    <ErpOperationsPanel key={userId} userId={userId} />
    <ErpActionCenter
        key={userId}
        userId={userId}
    />
</>
      )}

      {active === "inventory" && (
        <InventoryIntegrityPanel key={userId} userId={userId} />
      )}

      {active === "batches" && (
        <BatchAllocationPanel key={userId} userId={userId} />
      )}

      {active === "workforce" && (
        <WorkforceIntegrityPanel key={userId} userId={userId} />
      )}
    </section>
  );
}