import { Component } from 'react';
import type { ReactNode } from 'react';
import { Button } from '@/components/ui/button';

type Props = {
    children: ReactNode;
    resetKey?: string;
};

type State = {
    hasError: boolean;
};

export class ErrorBoundary extends Component<Props, State> {
    state: State = { hasError: false };

    static getDerivedStateFromError(): State {
        return { hasError: true };
    }

    componentDidUpdate(previousProps: Props): void {
        if (
            this.state.hasError &&
            previousProps.resetKey !== this.props.resetKey
        ) {
            this.setState({ hasError: false });
        }
    }

    render(): ReactNode {
        if (!this.state.hasError) {
            return this.props.children;
        }

        return (
            <div className="flex flex-1 flex-col items-center justify-center gap-3 p-8 text-center">
                <h1 className="text-2xl font-semibold">
                    Something went wrong on this page
                </h1>
                <p className="max-w-md text-sm text-muted-foreground">
                    Your headscale server wasn&apos;t changed by this error.
                    Reload to try again.
                </p>
                <Button
                    variant="outline"
                    onClick={() => window.location.reload()}
                >
                    Reload
                </Button>
            </div>
        );
    }
}
