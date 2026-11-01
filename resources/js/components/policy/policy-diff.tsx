import { unifiedMergeView } from '@codemirror/merge';
import { EditorState } from '@codemirror/state';
import { EditorView, lineNumbers } from '@codemirror/view';
import { json5 } from 'codemirror-json5';
import { useEffect, useRef } from 'react';
import { codeAppearance } from '@/lib/code-editor';

type Props = {
    original: string;
    modified: string;
};

export function PolicyDiff({ original, modified }: Props) {
    const container = useRef<HTMLDivElement>(null);

    useEffect(() => {
        const view = new EditorView({
            parent: container.current ?? undefined,
            state: EditorState.create({
                doc: modified,
                extensions: [
                    lineNumbers(),
                    json5(),
                    codeAppearance,
                    EditorView.lineWrapping,
                    EditorState.readOnly.of(true),
                    EditorView.editable.of(false),
                    unifiedMergeView({
                        original,
                        mergeControls: false,
                        gutter: true,
                        collapseUnchanged: { margin: 3, minSize: 6 },
                    }),
                ],
            }),
        });

        return () => view.destroy();
    }, [original, modified]);

    return (
        <div
            ref={container}
            data-test="policy-diff"
            className="overflow-hidden rounded-lg border border-sidebar-border/70 dark:border-sidebar-border [&_.cm-editor]:max-h-[50vh] [&_.cm-scroller]:overflow-auto"
        />
    );
}
