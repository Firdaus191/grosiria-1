import React from 'react';

export default function ProductArtwork({ product, size = 'md' }) {
    const artwork = product.artwork || {};
    const theme = artwork.svg_theme || {};
    const id = String(product.id || 'product').replace(/[^a-zA-Z0-9_-]/g, '-');
    const gradientId = `grad-${id}`;
    const shadowId = `shadow-${id}`;
    const packType = theme.packType || 'box';
    const brand = artwork.brand || 'GROSIRIA';
    const sizeBadge = artwork.size_badge || '';
    const frameLabel = artwork.frame_label || '';
    const title = theme.titleShort || '';
    const subtitle = theme.subShort || '';
    const from = theme.bgFrom || '#E2E8F0';
    const to = theme.bgTo || '#94A3B8';
    const accent = theme.accent || '#DC2626';
    const isSmall = size === 'sm';
    const isLarge = size === 'lg';
    const svgSize = isSmall ? 'h-13 w-13' : isLarge ? 'h-52 w-52' : 'h-26 w-26 sm:h-28 sm:w-28';

    return (
        <div className="relative flex aspect-square w-full select-none flex-col items-center justify-between overflow-hidden bg-white p-1.5">
            <div className="relative flex min-h-0 w-full flex-1 items-center justify-center" aria-label={product.name}>
                <svg viewBox="0 0 180 160" className={svgSize} role="img" aria-label={`Kemasan ${product.name}`}>
                    <defs>
                        <linearGradient id={gradientId} x1="0%" y1="0%" x2="100%" y2="100%">
                            <stop offset="0%" stopColor={from} />
                            <stop offset="100%" stopColor={to} />
                        </linearGradient>
                        <filter id={shadowId} x="-10%" y="-10%" width="120%" height="125%">
                            <feDropShadow dx="0" dy="4" stdDeviation="4" floodOpacity="0.16" />
                        </filter>
                    </defs>
                    <ellipse cx="86" cy="146" rx="42" ry="6" fill="#E2E8F0" />
                    {packType === 'tube' && (
                        <g filter={`url(#${shadowId})`}>
                            <polygon points="52,18 120,18 108,122 64,122" fill={`url(#${gradientId})`} />
                            <rect x="49" y="12" width="74" height="8" rx="3" fill="#334155" />
                            <rect x="67" y="122" width="38" height="20" rx="4" fill="#111827" />
                            <rect x="58" y="64" width="56" height="26" rx="3" fill="#F8FAFC" />
                            <text x="86" y="42" textAnchor="middle" fill="#FFFFFF" fontSize="11" fontWeight="800">{title}</text>
                            <text x="86" y="76" textAnchor="middle" fill="#0F172A" fontSize="8.5" fontWeight="800">{subtitle}</text>
                            <text x="86" y="86" textAnchor="middle" fill={accent} fontSize="6.5" fontWeight="700">{frameLabel}</text>
                        </g>
                    )}
                    {packType === 'bottle' && (
                        <g filter={`url(#${shadowId})`}>
                            <rect x="73" y="12" width="26" height="13" rx="3" fill={accent} />
                            <path d="M75,25 L97,25 L108,45 L64,45 Z" fill={from} opacity="0.9" />
                            <rect x="58" y="43" width="56" height="98" rx="14" fill={`url(#${gradientId})`} />
                            <rect x="58" y="65" width="56" height="50" fill="#FFFFFF" opacity="0.95" />
                            <rect x="58" y="65" width="56" height="7" fill={accent} />
                            <text x="86" y="86" textAnchor="middle" fill="#0F172A" fontSize="8.5" fontWeight="800">{title}</text>
                            <text x="86" y="100" textAnchor="middle" fill={to} fontSize="7.5" fontWeight="700">{subtitle}</text>
                        </g>
                    )}
                    {packType === 'box' && (
                        <g filter={`url(#${shadowId})`}>
                            <polygon points="52,26 64,16 116,16 108,26" fill={accent} />
                            <rect x="52" y="24" width="64" height="116" rx="6" fill={`url(#${gradientId})`} />
                            <circle cx="84" cy="64" r="22" fill="#FFFFFF" opacity="0.95" />
                            <text x="84" y="62" textAnchor="middle" fill={to} fontSize="8.5" fontWeight="800">{brand}</text>
                            <text x="84" y="72" textAnchor="middle" fill="#DC2626" fontSize="6.5" fontWeight="700">100% ASLI</text>
                            <rect x="58" y="96" width="52" height="28" rx="4" fill="#FFFFFF" opacity="0.92" />
                            <text x="84" y="109" textAnchor="middle" fill="#0F172A" fontSize="8" fontWeight="800">{title}</text>
                            <text x="84" y="119" textAnchor="middle" fill={to} fontSize="7" fontWeight="700">{subtitle}</text>
                        </g>
                    )}
                    {packType === 'pouch' && (
                        <g filter={`url(#${shadowId})`}>
                            <path d="M48,22 Q84,14 120,22 L126,136 Q84,144 42,136 Z" fill={`url(#${gradientId})`} />
                            <rect x="52" y="46" width="64" height="62" rx="8" fill="#FFFFFF" opacity="0.95" />
                            <rect x="60" y="32" width="48" height="11" rx="5" fill={accent} />
                            <text x="84" y="40" textAnchor="middle" fill="#FFFFFF" fontSize="6.5" fontWeight="800">KUALITAS SUPER</text>
                            <text x="84" y="72" textAnchor="middle" fill="#0F172A" fontSize="9.5" fontWeight="800">{title}</text>
                            <text x="84" y="88" textAnchor="middle" fill={to} fontSize="8" fontWeight="800">{subtitle}</text>
                        </g>
                    )}
                    {packType === 'cone' && (
                        <g filter={`url(#${shadowId})`}>
                            <ellipse cx="86" cy="36" rx="30" ry="18" fill="#57230A" />
                            <circle cx="76" cy="32" r="5" fill="#FDE68A" />
                            <circle cx="95" cy="30" r="4" fill="#FDE68A" />
                            <polygon points="56,40 116,40 86,142" fill={`url(#${gradientId})`} />
                            <polygon points="62,60 110,60 92,120 80,120" fill="#DC2626" />
                            <text x="86" y="82" textAnchor="middle" fill="#FFFFFF" fontSize="8.5" fontWeight="800">{title}</text>
                            <text x="86" y="94" textAnchor="middle" fill="#FEF08A" fontSize="6.5" fontWeight="700">{subtitle}</text>
                        </g>
                    )}
                    {packType === 'sachet' && (
                        <g filter={`url(#${shadowId})`}>
                            <rect x="48" y="24" width="74" height="112" rx="6" fill={`url(#${gradientId})`} />
                            <rect x="48" y="24" width="74" height="10" fill={accent} />
                            <rect x="55" y="48" width="60" height="56" rx="6" fill="#FFFFFF" />
                            <text x="85" y="72" textAnchor="middle" fill="#DC2626" fontSize="9" fontWeight="800">{title}</text>
                            <text x="85" y="86" textAnchor="middle" fill="#15803D" fontSize="7.5" fontWeight="700">{subtitle}</text>
                        </g>
                    )}
                </svg>
                {!isSmall && (
                    <div className="pointer-events-none absolute bottom-1 right-0.5 top-5 flex w-4 flex-col items-center justify-end">
                        <div className="rounded-t-full bg-[#D00B0B] px-0.5 py-1.5 text-[8px] font-bold leading-none tracking-tight text-white [writing-mode:vertical-rl] rotate-180">{brand}</div>
                        <div className="rounded-b-full bg-[#FACC15] px-0.5 py-1.5 text-[8px] font-extrabold leading-none text-[#B91C1C] [writing-mode:vertical-rl] rotate-180">{sizeBadge}</div>
                    </div>
                )}
            </div>
            {!isSmall && (
                <div className="w-full truncate rounded-b-sm rounded-t-lg bg-gradient-to-r from-[#B91C1C] via-[#DC2626] to-[#B91C1C] px-2 py-1 text-center text-[10px] font-semibold text-white shadow-xs">
                    {frameLabel}
                </div>
            )}
        </div>
    );
}
