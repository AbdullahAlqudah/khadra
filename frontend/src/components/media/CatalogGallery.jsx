import { useState } from "react";
import { Sprout } from "lucide-react";
import "../../styles/catalog-media.css";
import MediaAttribution from "./MediaAttribution";

function Picture({ image, ar, thumb, className }) {
    const [failed, setFailed] = useState(false);
    const src = thumb ? image?.thumbnail_url : image?.url;
    return (
        <div className={className}>
            {src && !failed ? (
                <img src={src} loading="lazy" decoding="async"
                    alt={ar ? image.alt_ar : image.alt_en}
                    onError={() => setFailed(true)} />
            ) : <Sprout size={48} strokeWidth={1.3} aria-hidden="true" />}
        </div>
    );
}

export default function CatalogGallery({ images = [], ar, detail = false, plant = false }) {
    const [selected, setSelected] = useState(null);
    const list = Array.isArray(images) ? images : [];
    const image = list.find(row => row.public_id === selected) || list[0];
    const frame = plant ? "kh-media-plant kh-media-frame" : "km-product-image kh-media-frame";
    if (!detail) {
        return (
            <>
                <Picture key={image?.thumbnail_url || "fallback"} image={image} ar={ar} thumb className={frame} />
                {plant && image && <MediaAttribution image={image} ar={ar} compact />}
            </>
        );
    }
    return (
        <div className="kh-media-gallery">
            <Picture key={image?.url || "fallback"} image={image} ar={ar} className={frame} />
            {list.length > 1 && (
                <div className="kh-media-thumbs" aria-label={ar ? "معرض الصور" : "Image gallery"}>
                    {list.map(row => (
                        <button type="button" key={row.public_id}
                            aria-pressed={row.public_id === image?.public_id}
                            aria-label={ar ? row.alt_ar : row.alt_en}
                            onClick={() => setSelected(row.public_id)}>
                            <Picture key={row.thumbnail_url} image={row} ar={ar} thumb className="kh-media-thumb" />
                        </button>
                    ))}
                </div>
            )}
            {image && <MediaAttribution image={image} ar={ar} />}
        </div>
    );
}
