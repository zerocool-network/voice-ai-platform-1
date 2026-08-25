import { Button } from '@/Components/catalyst/button';
import Link from '@tiptap/extension-link';
import Placeholder from '@tiptap/extension-placeholder';
import { EditorContent, useEditor } from '@tiptap/react';
import StarterKit from '@tiptap/starter-kit';
import clsx from 'clsx';
import { Bold, Italic, Link2, List, ListOrdered, Redo2, Undo2 } from 'lucide-react';
import { useEffect } from 'react';
import { useTranslation } from '@/hooks/useTranslation';

function ToolbarButton({ active, disabled, onClick, children, label }) {
    return (
        <Button
            type="button"
            plain
            disabled={disabled}
            aria-label={label}
            title={label}
            onClick={onClick}
            className={clsx(
                '!px-2 !py-1',
                active && 'bg-zinc-950/5 text-zinc-950 dark:bg-white/10 dark:text-white',
            )}
        >
            {children}
        </Button>
    );
}

export default function RichTextEditor({
    value = '',
    onChange,
    placeholder = '',
    invalid = false,
    disabled = false,
    className,
}) {
    const { t } = useTranslation();
    const editor = useEditor({
        extensions: [
            StarterKit.configure({
                heading: { levels: [2, 3] },
            }),
            Placeholder.configure({
                placeholder: placeholder || '…',
            }),
            Link.configure({
                openOnClick: false,
                autolink: true,
                defaultProtocol: 'https',
            }),
        ],
        content: value || '',
        editable: !disabled,
        immediatelyRender: false,
        editorProps: {
            attributes: {
                class: clsx(
                    'min-h-28 px-3 py-2 focus:outline-none',
                    'text-sm leading-6 text-zinc-950 dark:text-white',
                    '[&_p]:my-2 [&_ul]:my-2 [&_ul]:list-disc [&_ul]:pl-5',
                    '[&_ol]:my-2 [&_ol]:list-decimal [&_ol]:pl-5',
                    '[&_a]:text-blue-600 [&_a]:underline dark:[&_a]:text-blue-400',
                    '[&_h2]:mb-2 [&_h2]:mt-3 [&_h2]:text-base [&_h2]:font-semibold',
                    '[&_h3]:mb-2 [&_h3]:mt-3 [&_h3]:text-sm [&_h3]:font-semibold',
                ),
            },
        },
        onUpdate: ({ editor: current }) => {
            onChange?.(current.isEmpty ? '' : current.getHTML());
        },
    });

    useEffect(() => {
        if (!editor) {
            return;
        }

        const next = value || '';
        const current = editor.isEmpty ? '' : editor.getHTML();
        if (next !== current) {
            editor.commands.setContent(next, { emitUpdate: false });
        }
    }, [value, editor]);

    useEffect(() => {
        if (!editor) {
            return;
        }

        editor.setEditable(!disabled);
    }, [disabled, editor]);

    if (!editor) {
        return null;
    }

    const setLink = () => {
        const previous = editor.getAttributes('link').href;
        const url = window.prompt(t('hubspot.editor_link_prompt'), previous || 'https://');
        if (url === null) {
            return;
        }
        if (url === '') {
            editor.chain().focus().extendMarkRange('link').unsetLink().run();
            return;
        }
        editor.chain().focus().extendMarkRange('link').setLink({ href: url }).run();
    };

    return (
        <div
            data-slot="control"
            className={clsx(
                className,
                'rounded-lg border bg-white shadow-sm dark:bg-white/5',
                invalid
                    ? 'border-red-500 dark:border-red-600'
                    : 'border-zinc-950/10 dark:border-white/10',
                'focus-within:ring-2 focus-within:ring-blue-500',
            )}
        >
            <div className="sticky top-0 z-10 flex flex-wrap items-center gap-0.5 rounded-t-lg border-b border-zinc-950/10 bg-zinc-50 px-1.5 py-1 dark:border-white/10 dark:bg-zinc-900">
                <ToolbarButton
                    label={t('hubspot.editor_bold')}
                    active={editor.isActive('bold')}
                    disabled={disabled}
                    onClick={() => editor.chain().focus().toggleBold().run()}
                >
                    <Bold className="size-4" />
                </ToolbarButton>
                <ToolbarButton
                    label={t('hubspot.editor_italic')}
                    active={editor.isActive('italic')}
                    disabled={disabled}
                    onClick={() => editor.chain().focus().toggleItalic().run()}
                >
                    <Italic className="size-4" />
                </ToolbarButton>
                <ToolbarButton
                    label={t('hubspot.editor_bullet_list')}
                    active={editor.isActive('bulletList')}
                    disabled={disabled}
                    onClick={() => editor.chain().focus().toggleBulletList().run()}
                >
                    <List className="size-4" />
                </ToolbarButton>
                <ToolbarButton
                    label={t('hubspot.editor_ordered_list')}
                    active={editor.isActive('orderedList')}
                    disabled={disabled}
                    onClick={() => editor.chain().focus().toggleOrderedList().run()}
                >
                    <ListOrdered className="size-4" />
                </ToolbarButton>
                <ToolbarButton
                    label={t('hubspot.editor_link')}
                    active={editor.isActive('link')}
                    disabled={disabled}
                    onClick={setLink}
                >
                    <Link2 className="size-4" />
                </ToolbarButton>
                <span className="mx-1 h-4 w-px bg-zinc-950/10 dark:bg-white/10" />
                <ToolbarButton
                    label={t('hubspot.editor_undo')}
                    disabled={disabled || !editor.can().undo()}
                    onClick={() => editor.chain().focus().undo().run()}
                >
                    <Undo2 className="size-4" />
                </ToolbarButton>
                <ToolbarButton
                    label={t('hubspot.editor_redo')}
                    disabled={disabled || !editor.can().redo()}
                    onClick={() => editor.chain().focus().redo().run()}
                >
                    <Redo2 className="size-4" />
                </ToolbarButton>
            </div>
            <div className="max-h-64 overflow-y-auto overscroll-contain [scrollbar-gutter:stable] sm:max-h-80">
                <EditorContent editor={editor} />
            </div>
        </div>
    );
}

export function isRichTextProperty(name, type) {
    const fieldType = (type || 'string').toLowerCase();
    if (fieldType === 'html' || fieldType === 'richtext' || fieldType === 'rich_text') {
        return true;
    }

    const n = (name || '').toLowerCase();
    return n.includes('description')
        || n.includes('content')
        || n.includes('body')
        || n.includes('note')
        || n.includes('message')
        || n.includes('html');
}
