import { useState } from "react";
import { fireEvent, render, screen, waitFor } from "@testing-library/react";
import userEvent from "@testing-library/user-event";
import { afterEach, describe, expect, it, vi } from "vitest";
import useDashboardDrawer from "../hooks/useDashboardDrawer";

function Fixture() {
    const [open, setOpen] = useState(false);
    const { sidebarRef, menuRef } = useDashboardDrawer(open, setOpen);
    return <>
        <button ref={menuRef} onClick={() => setOpen(true)}>Open menu</button>
        {open && <aside ref={sidebarRef} tabIndex={-1}>
            <button className="dashboard-close" onClick={() => setOpen(false)}>Close menu</button>
            <a href="#target">Last link</a>
        </aside>}
    </>;
}
describe("dashboard mobile drawer", () => {
    afterEach(() => vi.unstubAllGlobals());
    it("focuses the drawer, confines keyboard navigation, closes on Escape and restores scrolling and focus", async () => {
        vi.stubGlobal("matchMedia", () => ({ matches: true, addEventListener: vi.fn(), removeEventListener: vi.fn() }));
        const before = document.body.style.overflow;
        const user = userEvent.setup();
        render(<Fixture/>);
        const open = screen.getByRole("button", { name: "Open menu" });
        await user.click(open);
        const close = screen.getByRole("button", { name: "Close menu" });
        await waitFor(() => expect(close).toHaveFocus());
        expect(document.body.style.overflow).toBe("hidden");
        const last = screen.getByRole("link", { name: "Last link" });
        last.focus();
        fireEvent.keyDown(document, { key: "Tab" });
        expect(close).toHaveFocus();
        fireEvent.keyDown(document, { key: "Tab", shiftKey: true });
        expect(last).toHaveFocus();
        fireEvent.keyDown(document, { key: "Escape" });
        await waitFor(() => expect(screen.queryByRole("button", { name: "Close menu" })).not.toBeInTheDocument());
        expect(document.body.style.overflow).toBe(before);
        expect(open).toHaveFocus();
    });
});
