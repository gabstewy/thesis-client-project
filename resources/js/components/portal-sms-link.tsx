import { Link } from '@inertiajs/react';

export default function PortalSmsLink() {
    return (
        <p className="text-sm">
            <Link
                href="/settings/mobile"
                className="underline underline-offset-4"
            >
                Set up or change grade text messages
            </Link>
        </p>
    );
}
