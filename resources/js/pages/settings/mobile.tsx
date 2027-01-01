import { Head, router, useForm } from '@inertiajs/react';
import Heading from '@/components/heading';
import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';

type Props = {
    number: string | null;
    verified: boolean;
    consentedAt: string | null;
    codePending: boolean;
    consentText: string;
};

export default function Mobile({
    number,
    verified,
    consentedAt,
    codePending,
    consentText,
}: Props) {
    const registration = useForm({ number: number ?? '' });
    const confirmation = useForm({ code: '' });
    const consent = useForm({ agree: false });
    const setConsent = (agree: boolean) =>
        router.patch(
            '/settings/mobile/consent',
            { agree },
            { preserveScroll: true },
        );

    const status = consentedAt
        ? `Grade texts are on for ${number} since ${consentedAt}.`
        : verified
          ? `${number} is confirmed. Grade texts are off until you agree below.`
          : codePending
            ? `Enter the code sent to ${number}. Grade texts are off.`
            : 'No confirmed number. Grade texts are off.';

    return (
        <>
            <Head title="Mobile number" />
            <div className="space-y-8">
                <Heading
                    variant="small"
                    title="Grade text messages"
                    description={status}
                />

                <form
                    className="space-y-3"
                    onSubmit={(event) => {
                        event.preventDefault();
                        registration.post('/settings/mobile', {
                            preserveScroll: true,
                            onSuccess: () => confirmation.reset(),
                        });
                    }}
                >
                    <Label htmlFor="number">1. Your mobile number</Label>
                    <Input
                        id="number"
                        type="tel"
                        inputMode="tel"
                        autoComplete="tel"
                        placeholder="09171234567"
                        required
                        value={registration.data.number}
                        onChange={(event) =>
                            registration.setData('number', event.target.value)
                        }
                    />
                    <InputError message={registration.errors.number} />
                    <Button disabled={registration.processing}>
                        Send code
                    </Button>
                </form>

                {codePending && (
                    <form
                        className="space-y-3"
                        onSubmit={(event) => {
                            event.preventDefault();
                            confirmation.post('/settings/mobile/verify', {
                                preserveScroll: true,
                            });
                        }}
                    >
                        <Label htmlFor="code">2. The 6-digit code</Label>
                        <Input
                            id="code"
                            inputMode="numeric"
                            autoComplete="one-time-code"
                            maxLength={6}
                            required
                            value={confirmation.data.code}
                            onChange={(event) =>
                                confirmation.setData('code', event.target.value)
                            }
                        />
                        <InputError message={confirmation.errors.code} />
                        <Button disabled={confirmation.processing}>
                            Confirm number
                        </Button>
                    </form>
                )}

                {verified && !consentedAt && (
                    <div className="space-y-3">
                        <label className="flex items-start gap-2 text-sm">
                            <input
                                type="checkbox"
                                className="mt-1"
                                checked={consent.data.agree}
                                onChange={(event) =>
                                    consent.setData(
                                        'agree',
                                        event.target.checked,
                                    )
                                }
                            />
                            <span>{consentText}</span>
                        </label>
                        <Button
                            type="button"
                            disabled={!consent.data.agree}
                            onClick={() => setConsent(true)}
                        >
                            Turn on grade texts
                        </Button>
                    </div>
                )}

                {consentedAt && (
                    <Button
                        type="button"
                        variant="outline"
                        onClick={() => setConsent(false)}
                    >
                        Stop grade texts
                    </Button>
                )}
            </div>
        </>
    );
}

Mobile.layout = {
    breadcrumbs: [{ title: 'Mobile number', href: '/settings/mobile' }],
};
