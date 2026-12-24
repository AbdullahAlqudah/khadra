import RoleOperationsPanel from "../../components/workforce/RoleOperationsPanel";
import { useWorkspaceStore } from "../../stores/workspaceStore";
import DashboardOverview from "../../components/dashboard/DashboardOverview";

export default function EmployeeDashboard() {
    const workspace = useWorkspaceStore((state) => state.activeWorkspace);
    return <><RoleOperationsPanel workspace={workspace} /><DashboardOverview type="employee" /></>;
}