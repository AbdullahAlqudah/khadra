import AuthenticatedService from "../components/auth/AuthenticatedService";
import AdminCatalogManagementPage from "../pages/admin/AdminCatalogManagementPage.jsx";
import BusinessAccountGuard from "../components/auth/BusinessAccountGuard";
import LandingPage from "../pages/public/LandingPage";
import { lazy, Suspense } from "react";
import {
    Routes,
    Route,
    Navigate,
} from "react-router-dom";

import SystemHealthPage from "../pages/public/SystemHealthPage";

import AuthLayout from "../layouts/AuthLayout";
import CustomerLayout from "../layouts/CustomerLayout";
import PartnerLayout from "../layouts/PartnerLayout";
import EmployeeLayout from "../layouts/EmployeeLayout";
import AdminLayout from "../layouts/AdminLayout";

import AccountLayout from "../components/account/AccountLayout";

import GuestRoute from "../components/auth/GuestRoute";
import ProtectedRoute from "../components/auth/ProtectedRoute";
import LegalConsentGuard from "../components/auth/LegalConsentGuard";
import PageLoader from "../components/common/PageLoader";

import LoginPage from "../pages/auth/LoginPage";
import RegisterPage from "../pages/auth/RegisterPage";
import TwoFactorPage from "../pages/auth/TwoFactorPage";
import ForgotPasswordPage from "../pages/auth/ForgotPasswordPage";
import ResetPasswordPage from "../pages/auth/ResetPasswordPage";
import VerifyEmailPage from "../pages/auth/VerifyEmailPage";
import WorkspaceSelectionPage from "../pages/auth/WorkspaceSelectionPage";
import LegalConsentPage from "../pages/auth/LegalConsentPage";

import AccountSettingsPage from "../pages/account/AccountSettingsPage";
import ProfilePage from "../pages/account/ProfilePage";
import SecurityPage from "../pages/account/SecurityPage";
import PreferencesPage from "../pages/account/PreferencesPage";

import OrganizationsPage from "../pages/organizations/OrganizationsPage";
import AcceptInvitationPage from "../pages/organizations/AcceptInvitationPage";
import { invitationPath } from "../utils/organizationInvitation";
import OrganizationDetailsPage from "../pages/organizations/OrganizationDetailsPage";

import PartnerRegistrationPage from "../pages/partner/PartnerRegistrationPage";

import VerificationRequestsPage from "../pages/verification/VerificationRequestsPage";
import VerificationDetailsPage from "../pages/verification/VerificationDetailsPage";

import CustomerDashboard from "../pages/customer/CustomerDashboard";
import PartnerDashboard from "../pages/partner/PartnerDashboard";
import EmployeeDashboard from "../pages/employee/EmployeeDashboard";

import ForbiddenPage from "../pages/errors/ForbiddenPage";
import NotFoundPage from "../pages/errors/NotFoundPage";

const AdminDashboard = lazy(() => import("../pages/admin/AdminDashboard"));
const AdminOrganizationsPage = lazy(() => import("../pages/admin/AdminOrganizationsPage"));
const AdminPartnersPage = lazy(() => import("../pages/admin/AdminPartnersPage"));
const AdminProductsPage = lazy(() => import("../pages/admin/AdminProductsPage"));
const AdminVerificationsPage = lazy(() => import("../pages/admin/AdminVerificationsPage"));
const PublicExpertDirectoryPage = lazy(() => import("../pages/public/PublicExpertDirectoryPage"));
const AdminExpertsPage = lazy(() => import("../pages/admin/AdminExpertsPage"));
const AdminUsersPage = lazy(() => import("../pages/admin/AdminUsersPage"));
const AdminRolesPage = lazy(() => import("../pages/admin/AdminRolesPage"));
const AdminAttendancePage = lazy(() => import("../pages/admin/AdminAttendancePage"));
const AdminWorkforcePage = lazy(() => import("../pages/admin/AdminWorkforcePage"));
const CatalogPage = lazy(() => import("../pages/public/CatalogPage"));
const MarketplaceCartPage = lazy(() => import("../pages/customer/MarketplaceCartPage"));
const SellerListingsPage = lazy(() => import("../pages/partner/SellerListingsPage"));
const SellerFulfillmentPage = lazy(() => import("../pages/partner/SellerFulfillmentPage"));
const SellerReturnsPage = lazy(() => import("../pages/partner/SellerReturnsPage"));
const MarketplaceSettlementsPage = lazy(() => import("../pages/partner/MarketplaceSettlementsPage"));
const MarketplaceJournalPage = lazy(() => import("../pages/admin/MarketplaceJournalPage"));
const ProcurementPage = lazy(() => import("../pages/admin/ProcurementPage"));

const AdminInventoryPage = lazy(() => import("../pages/admin/AdminInventoryPage"));

const AdminAdvancedInventoryPage = lazy(() => import("../pages/admin/AdminAdvancedInventoryPage"));

const AdminAgriculturePage = lazy(() => import('../pages/admin/AdminAgriculturePage'));

const PlantEncyclopediaPage = lazy(() => import('../pages/public/PlantEncyclopediaPage'));

const AgriculturalAiPage = lazy(() => import('../pages/public/AgriculturalAiPage'));
const AdminAiPage = lazy(() => import('../pages/admin/AdminAiPage'));
const MyGardenPage = lazy(() => import('../pages/public/MyGardenPage'));

const AdminProjectsPage = lazy(() => import('../pages/admin/AdminProjectsPage'));

const AdminFinancePage = lazy(() => import('../pages/admin/AdminFinancePage'));

const AdminCommissionsPage = lazy(() => import('../pages/admin/AdminCommissionsPage'));

const MarketplaceInvoicesPage = lazy(() => import('../pages/admin/MarketplaceInvoicesPage'));

const AdminOperationsPage = lazy(() => import('../pages/admin/AdminOperationsPage'));
const OperationsCatalogPage = lazy(() => import('../pages/public/OperationsCatalogPage'));
const CustomerCarePage = lazy(() => import('../pages/admin/CustomerCarePage'));

const AdminPlatformPage = lazy(() => import('../pages/admin/AdminPlatformPage'));
const ContentCenterPage = lazy(() => import('../pages/public/ContentCenterPage'));
const UnifiedFinancePage = lazy(() => import('../pages/admin/UnifiedFinancePage'));
const AdminModuleCenterPage = lazy(() => import('../pages/admin/AdminModuleCenterPage'));
const AdminReportsPage = lazy(() => import('../pages/admin/AdminReportsPage'));
const ServiceDirectoryPage = lazy(() => import('../pages/public/ServiceDirectoryPage'));

const GrowingAdvisorPage = lazy(() => import('../pages/public/GrowingAdvisorPage'));
const AgriculturalServicesPage = lazy(() => import('../pages/public/AgriculturalServicesPage'));
const AdminAgriculturalOperationsPage = lazy(() => import('../pages/admin/AdminAgriculturalOperationsPage'));
export default function AppRouter() {
    return (
        <Routes>
    <Route path="/agricultural-services" element={<Suspense fallback={<PageLoader />}><AgriculturalServicesPage /></Suspense>} />
    <Route path="/growing-advisor" element={<Suspense fallback={<PageLoader />}><GrowingAdvisorPage /></Suspense>} />
    <Route path="/discover-services" element={<Suspense fallback={<PageLoader />}><ServiceDirectoryPage /></Suspense>} />
    <Route path="/content-center" element={<Suspense fallback={<PageLoader />}><ContentCenterPage /></Suspense>} />
    <Route path="/customer-support" element={<Suspense fallback={<PageLoader />}><AuthenticatedService><CustomerCarePage /></AuthenticatedService></Suspense>} />
    <Route
        path="/services-hub"
        element={
            <Suspense fallback={<PageLoader />}>
                <ServicesHubPage />
            </Suspense>
        }
    />
    <Route path="/membership-plans" element={<Suspense fallback={<PageLoader />}><OperationsCatalogPage /></Suspense>} />
    <Route path="/equipment-rentals" element={<Suspense fallback={<PageLoader />}><OperationsCatalogPage key="equipment" equipment /></Suspense>} />
    <Route path="/my-garden" element={<Suspense fallback={<PageLoader />}><AuthenticatedService><MyGardenPage /></AuthenticatedService></Suspense>} />
    <Route path="/agricultural-ai" element={<Suspense fallback={<PageLoader />}><AuthenticatedService><AgriculturalAiPage /></AuthenticatedService></Suspense>} />
    <Route path="/experts" element={<PublicExpertDirectoryPage />} />
                <Route path="/encyclopedia" element={<Suspense fallback={<PageLoader />}><PlantEncyclopediaPage /></Suspense>} />
            <Route path="/catalog/:slug?" element={<Suspense fallback={<PageLoader />}><CatalogPage /></Suspense>} />
            <Route
                path="/"
                element={<LandingPage />}
            />

            <Route
                path="/system-health"
                element={<SystemHealthPage />}
            />

            <Route element={<AuthLayout />}>
                <Route path={invitationPath} element={<AcceptInvitationPage />} />
            </Route>

            <Route path="/auth" element={<AuthLayout />}>
                <Route element={<GuestRoute />}>
                    <Route path="login" element={<LoginPage />} />

                    <Route path="register" element={<RegisterPage />} />

                    <Route
                        path="forgot-password"
                        element={<ForgotPasswordPage />}
                    />

                    <Route
                        path="reset-password"
                        element={<ResetPasswordPage />}
                    />

                    <Route
                        path="verify-email"
                        element={<VerifyEmailPage />}
                    />
                </Route>

                <Route
                    path="two-factor"
                    element={<TwoFactorPage />}
                />
            </Route>

            <Route element={<ProtectedRoute />}>
                <Route
                    path="/legal/consents"
                    element={<LegalConsentPage />}
                />

                <Route element={<LegalConsentGuard />}>
                    <Route
                        path="/workspaces"
                        element={<WorkspaceSelectionPage />}
                    />

                    {/* Shared account management */}

                    <Route
                        path="/account"
                        element={<AccountLayout />}
                    >
                        <Route
                            index
                            element={<AccountSettingsPage />}
                        />

                        <Route
                            path="profile"
                            element={<ProfilePage />}
                        />

                        <Route
                            path="security"
                            element={<SecurityPage />}
                        />

                        <Route
                            path="preferences"
                            element={<PreferencesPage />}
                        />

                        <Route
                            path="organizations"
                            element={<OrganizationsPage />}
                        />

                        <Route
                            path="organizations/:publicId"
                            element={<OrganizationDetailsPage />}
                        />

                        <Route element={<BusinessAccountGuard />}><Route
                            path="partner"
                            element={<PartnerRegistrationPage />}
                        /></Route>

                        <Route
                            path="verification"
                            element={<VerificationRequestsPage />}
                        />

                        <Route
                            path="verification/:publicId"
                            element={<VerificationDetailsPage />}
                        />
                    </Route>

                    {/* Customer workspace */}

                    <Route
                        element={
                            <ProtectedRoute workspaceType="customer" />
                        }
                    >
                        <Route
                            path="/customer"
                            element={<CustomerLayout />}
                        >
                            <Route
                                index
                                element={
                                    <Navigate to="dashboard" replace />
                                }
                            />

                            <Route
                                path="dashboard"
                                element={<CustomerDashboard />}
                            />
                            <Route path="cart" element={<Suspense fallback={<PageLoader />}><MarketplaceCartPage /></Suspense>} />
                            <Route path="orders" element={<Suspense fallback={<PageLoader />}><MarketplaceCartPage history /></Suspense>} />
                            <Route path="orders/:order" element={<Suspense fallback={<PageLoader />}><MarketplaceCartPage /></Suspense>} />
                        </Route>
                    </Route>

                    {/* Partner workspace */}

                    <Route
                        element={
                            <ProtectedRoute workspaceType="partner" />
                        }
                    >
                        <Route
                            path="/partner"
                            element={<PartnerLayout />}
                        >
                            <Route
                                index
                                element={
                                    <Navigate to="dashboard" replace />
                                }
                            />

                            <Route
                                path="dashboard"
                                element={<PartnerDashboard />}
                            />
                            <Route path="listings" element={<Suspense fallback={<PageLoader />}><SellerListingsPage /></Suspense>} />
                            <Route path="fulfillment/:order?" element={<Suspense fallback={<PageLoader />}><SellerFulfillmentPage /></Suspense>} />
                            <Route path="returns" element={<Suspense fallback={<PageLoader />}><SellerReturnsPage /></Suspense>} />
                            <Route path="settlements" element={<Suspense fallback={<PageLoader />}><MarketplaceSettlementsPage /></Suspense>} />
                        </Route>
                    </Route>

                    {/* Employee workspace */}

                    <Route
                        element={
                            <ProtectedRoute workspaceType="employee" />
                        }
                    >
                        <Route
                            path="/employee"
                            element={<EmployeeLayout />}
                        >
                            <Route
                                index
                                element={
                                    <Navigate to="dashboard" replace />
                                }
                            />

                            <Route
                                path="dashboard"
                                element={<EmployeeDashboard />}
                            />
                        </Route>
                    </Route>

                    {/* Admin workspace */}

                    <Route
                        element={
                            <ProtectedRoute
                                workspaceType="admin"
                                requireOperational
                            />
                        }
                    >
                        <Route
                            path="/admin"
                            element={
                                <Suspense fallback={<PageLoader />}>
                                    <AdminLayout />
                                </Suspense>
                            }
                        >
                            <Route
                                index
                                element={
                                    <Navigate to="dashboard" replace />
                                }
                            />

                            <Route
                                path="dashboard"
                                element={<AdminDashboard />}
                            />

                            <Route
                                path="users"
                                element={<AdminUsersPage />}
                            />

                            <Route
                                path="roles"
                                element={<AdminRolesPage />}
                            />

                            <Route path="attendance" element={<AdminAttendancePage />} />
                            <Route path="products" element={<Suspense fallback={<PageLoader />}><AdminProductsPage /></Suspense>} />
                            <Route path="catalog-management" element={<Suspense fallback={<PageLoader />}><AdminCatalogManagementPage /></Suspense>} />
    <Route path="nursery" element={<Suspense fallback={<PageLoader />}><AdminAgriculturalOperationsPage nursery /></Suspense>} />
    <Route path="agricultural-services" element={<Suspense fallback={<PageLoader />}><AdminAgriculturalOperationsPage /></Suspense>} />
    <Route path="unified-finance" element={<Suspense fallback={<PageLoader />}><UnifiedFinancePage /></Suspense>} />
    <Route path="modules" element={<Suspense fallback={<PageLoader />}><AdminModuleCenterPage /></Suspense>} />
    <Route path="reports" element={<Suspense fallback={<PageLoader />}><AdminReportsPage /></Suspense>} />
                            <Route path="settlements" element={<MarketplaceSettlementsPage finance />} />
                            <Route path="journal" element={<MarketplaceJournalPage />} />
    <Route path="finance" element={<Suspense fallback={<PageLoader />}><AdminFinancePage /></Suspense>} />
    <Route path="commissions" element={<Suspense fallback={<PageLoader />}><AdminCommissionsPage /></Suspense>} />
    <Route path="invoices" element={<Suspense fallback={<PageLoader />}><MarketplaceInvoicesPage admin /></Suspense>} />
    <Route path="operations" element={<Suspense fallback={<PageLoader />}><AdminOperationsPage /></Suspense>} />
    <Route path="customer-care" element={<Suspense fallback={<PageLoader />}><CustomerCarePage admin /></Suspense>} />
    <Route path="platform" element={<Suspense fallback={<PageLoader />}><AdminPlatformPage /></Suspense>} />
                            <Route path="procurement" element={<ProcurementPage />} />
                <Route path="agriculture" element={<AdminAgriculturePage />} />
    <Route path="ai" element={<Suspense fallback={<PageLoader />}><AdminAiPage /></Suspense>} />
<Route path="inventory" element={<Suspense fallback={<PageLoader />}><AdminInventoryPage /></Suspense>} />
<Route path="advanced-inventory" element={<Suspense fallback={<PageLoader />}><AdminAdvancedInventoryPage /></Suspense>} />
                            <Route path="teams" element={<AdminWorkforcePage key="teams" module="teams" />} />
    <Route path="projects" element={<Suspense fallback={<PageLoader />}><AdminProjectsPage /></Suspense>} />
                            <Route path="work-logs" element={<AdminWorkforcePage key="work_logs" module="work_logs" />} />

                            <Route
                                path="organizations"
                                element={<AdminOrganizationsPage />}
                            />

                            <Route
                                path="partners"
                                element={<AdminPartnersPage />}
                            />

                            <Route
                                path="verifications"
                                element={<AdminVerificationsPage />}
                            />

                            <Route
                                path="experts"
                                element={<AdminExpertsPage />}
                            />
                        </Route>
                    </Route>
                </Route>
            </Route>

            <Route
                path="/forbidden"
                element={<ForbiddenPage />}
            />

            <Route
                path="*"
                element={<NotFoundPage />}
            />
        </Routes>
    );
}


const ServicesHubPage = lazy(
    () => import("../pages/public/ServicesHubPage")
);