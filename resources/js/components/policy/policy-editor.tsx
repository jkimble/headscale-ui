import { lintGutter, setDiagnostics } from '@codemirror/lint';
import { Compartment, EditorState } from '@codemirror/state';
import { EditorView } from '@codemirror/view';
import { basicSetup } from 'codemirror';
import { json5 } from 'codemirror-json5';
import { useEffect, useRef } from 'react';
import { codeAppearance } from '@/lib/code-editor';

export type EditorProblem = {
    line: number;
    column: number | null;
    message: string;
};

type Props = {
    value: string;
    readOnly: boolean;
    problem: EditorProblem | null;
    onChange: (value: string) => void;
};

const readOnlyMode = new Compartment();

function readOnlyExtensions(readOnly: boolean) {
    return [
        EditorState.readOnly.of(readOnly),
        EditorView.editable.of(!readOnly),
    ];
}

function diagnosticFor(view: EditorView, problem: EditorProblem) {
    const { doc } = view.state;
    const line = doc.line(Math.min(problem.line, doc.lines));
    const from = Math.min(line.from + (problem.column ?? 1) - 1, line.to);

    return {
        from,
        to: Math.min(from + 1, doc.length),
        severity: 'error' as const,
        message: problem.message,
    };
}

export function PolicyEditor({ value, readOnly, problem, onChange }: Props) {
    const container = useRef<HTMLDivElement>(null);
    const view = useRef<EditorView | null>(null);
    const latestOnChange = useRef(onChange);

    useEffect(() => {
        latestOnChange.current = onChange;
    }, [onChange]);

    useEffect(() => {
        const editor = new EditorView({
            parent: container.current ?? undefined,
            state: EditorState.create({
                doc: value,
                extensions: [
                    basicSetup,
                    json5(),
                    lintGutter(),
                    codeAppearance,
                    EditorView.lineWrapping,
                    readOnlyMode.of(readOnlyExtensions(readOnly)),
                    EditorView.updateListener.of((update) => {
                        if (update.docChanged) {
                            latestOnChange.current(update.state.doc.toString());
                        }
                    }),
                ],
            }),
        });

        view.current = editor;

        return () => {
            editor.destroy();
            view.current = null;
        };
        // The editor owns its document after this, and the effects below sync it.
    }, []);

    useEffect(() => {
        const editor = view.current;

        if (editor && editor.state.doc.toString() !== value) {
            editor.dispatch({
                changes: {
                    from: 0,
                    to: editor.state.doc.length,
                    insert: value,
                },
            });
        }
    }, [value]);

    useEffect(() => {
        view.current?.dispatch({
            effects: readOnlyMode.reconfigure(readOnlyExtensions(readOnly)),
        });
    }, [readOnly]);

    useEffect(() => {
        const editor = view.current;

        if (editor) {
            editor.dispatch(
                setDiagnostics(
                    editor.state,
                    problem ? [diagnosticFor(editor, problem)] : [],
                ),
            );
        }
    }, [problem]);

    return (
        <div
            ref={container}
            data-test="policy-editor"
            className="overflow-hidden rounded-xl border border-sidebar-border/70 dark:border-sidebar-border [&_.cm-editor]:max-h-[65vh] [&_.cm-editor]:min-h-64 [&_.cm-scroller]:overflow-auto"
        />
    );
}
