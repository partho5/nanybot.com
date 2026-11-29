import UnsavedIndicator from './unsaved-indicator';

export type AutosaveState = {
    status: 'idle' | 'saving' | 'saved' | 'error';
    message?: string;
};

/** "Saving… / Saved / Autosave failed / Unsaved changes" next to the save button. Never a pop-up. */
export default function SaveStatus({
    dirty,
    autosave,
}: {
    dirty: boolean;
    autosave: AutosaveState;
}) {
    if (autosave.status === 'saving') {
        return <Status>Saving…</Status>;
    }

    if (dirty && autosave.status === 'error') {
        return (
            <Status title={autosave.message} alert>
                Autosave failed
                {autosave.message ? `: ${autosave.message}` : ''}
            </Status>
        );
    }

    if (dirty) {
        return <UnsavedIndicator />;
    }

    if (autosave.status === 'saved') {
        return <Status>Saved</Status>;
    }

    return null;
}

function Status({
    children,
    title,
    alert = false,
}: {
    children: React.ReactNode;
    title?: string;
    alert?: boolean;
}) {
    return (
        <span
            role="status"
            title={title}
            className="inline-flex max-w-full min-w-0 items-center gap-1.5 text-xs text-muted-foreground"
        >
            {alert && (
                <span
                    aria-hidden="true"
                    className="size-2 shrink-0 rounded-full bg-[#b83119] dark:bg-[#e0583d]"
                />
            )}
            <span className="truncate">{children}</span>
        </span>
    );
}
