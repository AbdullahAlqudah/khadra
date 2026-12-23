import { render, screen, fireEvent } from "@testing-library/react";
import { expect, it } from "vitest";
import CatalogGallery from "../components/media/CatalogGallery";

const rows = [
    { public_id: "a", alt_ar: "زيتون", alt_en: "Olive", url: "/a", thumbnail_url: "/a-thumb", credit: "Test", rights: "Own" },
    { public_id: "b", alt_ar: "ورقة", alt_en: "Leaf", url: "/b", thumbnail_url: "/b-thumb", credit: "Test", rights: "Own" },
];

it("shows localized images and permits gallery navigation", () => {
    render(<CatalogGallery images={rows} ar detail />);
    expect(screen.getAllByAltText("زيتون")[0]).toHaveAttribute("src", "/a");
    fireEvent.click(screen.getByRole("button", { name: "ورقة" }));
    expect(screen.getAllByAltText("ورقة")[0]).toHaveAttribute("src", "/b");
});

it("uses the thumbnail on a card and falls back when unavailable", () => {
    render(<CatalogGallery images={rows} ar={false} />);
    const image = screen.getByAltText("Olive");
    expect(image).toHaveAttribute("src", "/a-thumb");
    fireEvent.error(image);
    expect(screen.queryByRole("img")).not.toBeInTheDocument();
});
