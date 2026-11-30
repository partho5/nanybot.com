import { Node } from '@tiptap/core';
import { TextSelection } from '@tiptap/pm/state';
import { ReactNodeViewRenderer } from '@tiptap/react';
import {
    DEFAULT_LINK_BUTTON_COLOR,
    LINK_BUTTON_COLORS,
} from '@/components/editor/block-palette';
import type {
    LinkButtonAlign,
    LinkButtonColorKey,
} from '@/components/editor/block-palette';
import LinkButtonBlock from '@/components/editor/link-button-block';

export type LinkButtonAttrs = {
    text: string;
    href: string;
    variant: LinkButtonColorKey;
    align: LinkButtonAlign;
    newTab: boolean;
};

declare module '@tiptap/core' {
    interface Commands<ReturnType> {
        linkButton: {
            /** Insert as its own block after the block holding the cursor, with the cursor in a paragraph below. */
            insertLinkButton: (attrs: LinkButtonAttrs) => ReturnType;
        };
    }
}

export type LinkButtonOptions = {
    /** Called when an existing button is clicked in the editor, to reopen the dialog. */
    onEdit: ((pos: number, attrs: LinkButtonAttrs) => void) | null;
};

// Wrapper blocks the button may sit inside; lists, tables and quotes are skipped so
// the button lands after the whole list/table rather than inside one item or cell.
const HOST_BLOCKS = ['doc', 'callout', 'sectionBlock'];

export const LinkButton = Node.create<LinkButtonOptions>({
    name: 'linkButton',

    group: 'block',

    atom: true,

    selectable: true,

    draggable: true,

    addOptions() {
        return { onEdit: null };
    },

    addAttributes() {
        return {
            text: {
                default: '',
                parseHTML: (element) =>
                    element.querySelector('a')?.textContent?.trim() ?? '',
            },
            href: {
                default: '',
                parseHTML: (element) =>
                    element.querySelector('a')?.getAttribute('href') ?? '',
            },
            variant: {
                default: DEFAULT_LINK_BUTTON_COLOR,
                parseHTML: (element) => {
                    const v = element.getAttribute('data-variant') ?? '';

                    return v in LINK_BUTTON_COLORS
                        ? v
                        : DEFAULT_LINK_BUTTON_COLOR;
                },
            },
            align: {
                default: 'left',
                parseHTML: (element) =>
                    element.getAttribute('data-align') === 'center'
                        ? 'center'
                        : 'left',
            },
            newTab: {
                default: false,
                parseHTML: (element) =>
                    element.querySelector('a')?.getAttribute('target') ===
                    '_blank',
            },
        };
    },

    parseHTML() {
        return [{ tag: 'div[data-type="link-button"]' }];
    },

    renderHTML({ node }) {
        const { text, href, variant, align, newTab } = node.attrs;
        const anchor: Record<string, string> = { href };

        if (newTab) {
            anchor.target = '_blank';
            anchor.rel = 'noopener noreferrer';
        }

        return [
            'div',
            {
                'data-type': 'link-button',
                'data-variant': variant,
                'data-align': align,
            },
            ['a', anchor, text],
        ];
    },

    addNodeView() {
        return ReactNodeViewRenderer(LinkButtonBlock);
    },

    addCommands() {
        return {
            insertLinkButton:
                (attrs: LinkButtonAttrs) =>
                ({ state, tr, dispatch }) => {
                    const type = state.schema.nodes[this.name];
                    const paragraph = state.schema.nodes.paragraph;
                    const { $to } = state.selection;

                    // Find the end of the block that holds the cursor.
                    let pos = $to.pos;

                    for (let d = $to.depth; d >= 1; d--) {
                        if (HOST_BLOCKS.includes($to.node(d - 1).type.name)) {
                            pos = $to.after(d);
                            break;
                        }
                    }

                    const $pos = tr.doc.resolve(pos);

                    if (
                        !$pos.parent.canReplaceWith(
                            $pos.index(),
                            $pos.index(),
                            type,
                        )
                    ) {
                        return false;
                    }

                    if (!dispatch) {
                        return true;
                    }

                    tr.insert(pos, type.create(attrs));

                    // Cursor goes in the paragraph below: reuse the next one, else add one.
                    const after = pos + 1;
                    const next = tr.doc.resolve(after).nodeAfter;

                    if (!next || next.type !== paragraph) {
                        tr.insert(after, paragraph.create());
                    }

                    tr.setSelection(
                        TextSelection.near(tr.doc.resolve(after + 1)),
                    );
                    dispatch(tr.scrollIntoView());

                    return true;
                },
        };
    },
});
