import { NodeViewWrapper } from '@tiptap/react';
import type { NodeViewProps } from '@tiptap/react';
import type { LinkButtonAttrs } from '@/extensions/link-button-extension';

/**
 * The button as readers see it. The wrapper carries the same data-* attributes as
 * the published HTML, so app.css styles it exactly like blog.css / docs.css do.
 * A click opens the edit dialog instead of following the link.
 */
export default function LinkButtonBlock({
    node,
    extension,
    getPos,
    selected,
}: NodeViewProps) {
    const attrs = node.attrs as LinkButtonAttrs;

    function edit(e: React.MouseEvent) {
        e.preventDefault();
        e.stopPropagation();

        const pos = getPos();

        if (typeof pos === 'number') {
            extension.options.onEdit?.(pos, attrs);
        }
    }

    return (
        <NodeViewWrapper
            data-type="link-button"
            data-variant={attrs.variant}
            data-align={attrs.align}
            data-selected={selected ? 'true' : undefined}
            contentEditable={false}
        >
            <a
                href={attrs.href || '#'}
                title="Edit link button"
                draggable={false}
                onClick={edit}
            >
                {attrs.text || 'Button'}
            </a>
        </NodeViewWrapper>
    );
}
