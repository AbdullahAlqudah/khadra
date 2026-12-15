import { render, screen } from "@testing-library/react";
import { describe, expect, it, vi } from "vitest";
import ActionToast from "./ActionToast";

describe("ActionToast", () => {
    it("keeps modal feedback inside the dialog's top layer", () => {
        render(
            <dialog open aria-label="Verification details">
                <ActionToast
                    message="Decision notes are required."
                    type="error"
                    insideDialog
                    onClose={vi.fn()}
                />
            </dialog>
        );

        expect(screen.getByRole("dialog")).toContainElement(screen.getByRole("alert"));
    });

    it("portals page feedback to the body", () => {
        render(<ActionToast message="Request submitted for review." onClose={vi.fn()} />);

        expect(screen.getByRole("status").parentElement).toBe(document.body);
    });
});
