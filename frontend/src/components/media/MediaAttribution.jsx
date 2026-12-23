function sourceLink(value, hosts) {
    try {
        const url = new URL(value);
        return url.protocol === 'https:' && !url.username && !url.password && hosts.includes(url.hostname) ? url.href : '';
    } catch {
        return '';
    }
}

export default function MediaAttribution({ image, ar, compact = false }) {
    const [author, source] = (image.credit || '').split(' | ');
    const [license, licenseUrl, changes] = (image.rights || '').split(' | ');
    const sourceHref = sourceLink(source, ['commons.wikimedia.org']);
    const licenseHref = sourceLink(licenseUrl, ['creativecommons.org', 'commons.wikimedia.org']);
    if (!sourceHref || !licenseHref) {
        return compact ? null : <p className="kh-media-credit">{image.credit} · {image.rights}</p>;
    }
    if (compact) {
        return <span className="kh-media-credit block" dir="ltr">{author} · {license}</span>;
    }
    return (
        <p className="kh-media-credit" dir="ltr">
            {author} · <a className="underline" href={sourceHref} target="_blank" rel="noopener noreferrer">{ar ? 'المصدر' : 'Source'}</a>
            {' · '}<a className="underline" href={licenseHref} target="_blank" rel="noopener noreferrer">{license}</a>
            {changes && <> · {ar ? 'تم تغيير الحجم والتحويل إلى WebP وإزالة البيانات الوصفية.' : changes}</>}
        </p>
    );
}
