import { useState } from "react";
import "./WalletWorkspace.css";
import { useQuery } from "@tanstack/react-query";
import walletService from "../services/walletService";
import { formatWalletMoney } from "../utils/walletMoney";

function WalletHistory({ userId, account, ar }) {
    const [page, setPage] = useState(1);

    const history = useQuery({
        queryKey: [
            "wallet",
            userId,
            account.public_id,
            page,
        ],
        queryFn: () =>
            walletService.history(account.public_id, page),
        retry: false,
        gcTime: 0,
    });

    return (
        <section>
            <h4>{ar ? "سجل العمليات" : "Transaction history"}</h4>

            {history.isPending && (
                <p>{ar ? "جاري التحميل..." : "Loading..."}</p>
            )}

            {history.isError && (
                <p role="alert">
                    {ar ? "تعذر تحميل العمليات" : "Unable to load history"}
                </p>
            )}

            {history.isSuccess && !history.data.data.length && (
                <p>{ar ? "لا توجد عمليات" : "No transactions"}</p>
            )}

            {history.data?.data?.map((entry) => (
                <article key={entry.public_id}>
                    <strong>
                        {entry.direction === "credit" ? "+" : "-"}
                        {formatWalletMoney(
                            entry.amount_minor,
                            account.decimal_places,
                            account.currency
                        )}
                    </strong>

                    <p>{entry.created_at}</p>
                </article>
            ))}

            <button
                type="button"
                disabled={page <= 1 || history.isFetching}
                onClick={() => setPage((value) => value - 1)}
            >
                {ar ? "السابق" : "Previous"}
            </button>

            <button
                type="button"
                disabled={
                    page >= (history.data?.meta?.last_page ?? 1)
                    || history.isFetching
                }
                onClick={() => setPage((value) => value + 1)}
            >
                {ar ? "التالي" : "Next"}
            </button>
        </section>
    );
}

export default function WalletBalancePanel({
    userId,
    language = "en",
}) {
    const ar = language === "ar";
    const [selected, setSelected] = useState(null);

    const accounts = useQuery({
        queryKey: ["wallet", userId, "accounts"],
        queryFn: walletService.accounts,
        enabled: Boolean(userId),
        retry: false,
        gcTime: 0,
    });

    const records = accounts.data?.data ?? [];

    const account = records.find(
        (record) => record.public_id === selected
    );

    return (
        <section
            className="wallet-balance-panel"
            dir={ar ? "rtl" : "ltr"}
        >
            <h2>{ar ? "محفظتي" : "My wallet"}</h2>

            <p>
                {ar
                    ? "الشحن والسحب والدفع الحقيقي غير متاح حاليا."
                    : "Real funding, withdrawals and payments are unavailable."}
            </p>

            {accounts.isPending && (
                <p>{ar ? "جاري التحميل..." : "Loading..."}</p>
            )}

            {accounts.isError && (
                <p role="alert">
                    {ar ? "تعذر تحميل المحفظة" : "Unable to load wallet"}
                </p>
            )}

            {accounts.isSuccess && records.length === 0 && (
                <p>
                    {ar
                        ? "لا توجد محافظ منشأة لحسابك."
                        : "No wallets have been created for your account."}
                </p>
            )}

            {records.map((record) => (
                <article key={record.public_id}>
                    <h3>{record.currency}</h3>

                    <strong>
                        {formatWalletMoney(
                            record.balance_minor,
                            record.decimal_places,
                            record.currency
                        )}
                    </strong>

                    <p>
                        {record.mode === "sandbox"
                            ? (ar ? "رصيد تجريبي" : "Sandbox balance")
                            : (ar ? "رصيد غير متاح" : "Unavailable balance")}
                    </p>

                    <button
                        type="button"
                        onClick={() => setSelected(record.public_id)}
                    >
                        {ar ? "عرض العمليات" : "View transactions"}
                    </button>
                </article>
            ))}

            {account && (
                <WalletHistory
                    key={account.public_id}
                    userId={userId}
                    account={account}
                    ar={ar}
                />
            )}
        </section>
    );
}