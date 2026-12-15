import { useState } from "react";
import { useMutation, useQuery, useQueryClient } from "@tanstack/react-query";
import { Link } from "react-router-dom";
import FormError from "../common/FormError";
import Pagination from "../common/Pagination";
import { canShop, formatMinor, marketplaceService } from "../../services/marketplaceService";
import { useWorkspaceStore } from "../../stores/workspaceStore";
import { normalizeApiError } from "../../utils/apiErrors";

export default function ProductOffers({ slug, language }) {
    const [page, setPage] = useState(1);
    const workspace = useWorkspaceStore((state) => state.activeWorkspace);
    const shopping = canShop(workspace);
    const scope = workspace?.public_id;
    const client = useQueryClient();
    const arabic = language.startsWith("ar");
    const t = (ar, en) => arabic ? ar : en;
    const offers = useQuery({ queryKey: ["marketplace-offers", slug, page], queryFn: () => marketplaceService.offers(slug, page) });
    const cart = useQuery({
        queryKey: ["marketplace-cart", scope],
        queryFn: () => marketplaceService.cart(scope),
        enabled: shopping,
    });
    const add = useMutation({
        mutationFn: ({ customer, listing }) => marketplaceService.quantity(customer, listing, 1),
        onSuccess(lines, { customer }) {
            client.setQueryData(["marketplace-cart", customer], lines);
        },
    });

    return <section className="account-panel account-stack mt-4">
        <h2 className="font-semibold">{t("عروض البائعين", "Seller offers")}</h2>
        {offers.isPending && <p role="status">{t("جارٍ تحميل العروض…", "Loading offers…")}</p>}
        <FormError message={offers.isError || add.isError || shopping && cart.isError
            ? normalizeApiError(offers.error || add.error || cart.error).message : null} />
        {offers.isSuccess && !offers.data.data.length && <p>{t("لا توجد عروض متاحة حالياً.", "No offers are currently available.")}</p>}
        {offers.data?.data.length > 0 && <ul className="account-stack">{offers.data.data.map((offer) => (
            <li className="flex flex-wrap items-center gap-4" key={offer.public_id}>
                <span>{offer.seller_name || offer.seller_legal_name} · {arabic ? offer.name_ar : offer.name_en}</span>
                <strong>{formatMinor(offer.unit_price_minor, offer.currency, offer.decimal_places, language)}</strong>
                {shopping && (cart.data?.some((line) => line.listing_public_id === offer.public_id) ?
                    <Link className="auth-link" to="/customer/cart">{t("في السلة", "In your cart")}</Link> :
                    <button type="button" className="account-secondary" disabled={!cart.isSuccess || add.isPending}
                        onClick={() => add.mutate({ customer: scope, listing: offer.public_id })}>
                        {t("أضف للسلة", "Add to cart")}
                    </button>)}
            </li>
        ))}</ul>}
        {!shopping && offers.data?.data.length > 0 && <Link className="auth-link" to="/workspaces">
            {t("اختر مساحة عميل للتسوق", "Choose a customer workspace to shop")}
        </Link>}
        <Pagination meta={offers.data?.meta} onChange={setPage} />
    </section>;
}
