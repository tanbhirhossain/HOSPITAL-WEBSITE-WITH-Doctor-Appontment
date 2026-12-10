<?php
/**
 * Step 5 - Centres of Excellence (content doc section 6).
 *
 * Replaces the six template centres (Cardiac, Oncology, Mother & Child,
 * Aesthetic & Laser, Dental, Surgical) with the seven approved centres,
 * and writes each centre's own page copy: sub-line, about paragraph,
 * conditions, services and FAQs.
 *
 * The retired rows are deactivated, not deleted, so every linked record
 * (centre_contents, translations) stays available for rollback.
 */
require "vendor/autoload.php";
$app = require_once "bootstrap/app.php";
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Cache;

$CENTRES = json_decode(base64_decode('W3siZG9jX25hbWUiOiAiRmVydGlsaXR5ICYgUmVzZWFyY2ggQ2VudGVyIChBTVogSVZGKSIsICJ0aXRsZSI6ICJGZXJ0aWxpdHkgJiBSZXNlYXJjaCAoSVZGKSBDZW50ZXIiLCAic2x1ZyI6ICJmZXJ0aWxpdHktcmVzZWFyY2gtY2VudGVyIiwgImNhcmRfbGluZSI6ICJJbmZlcnRpbGl0eSB0ZXN0cywgSVVJLCBJVkYgYW5kIElDU0kgZm9yIGNvdXBsZXMgaG9waW5nIHRvIGJlY29tZSBwYXJlbnRzLiIsICJpbWFnZSI6ICIvYXNzZXRzL2ltYWdlcy9jZW50ZXItbW90aGVyLmpwZyIsICJkZXBhcnRtZW50IjogbnVsbCwgInN1YmxpbmUiOiAiWW91ciBQYXRoIHRvIFBhcmVudGhvb2QsIFdpdGggQ2FyZSBhdCBFdmVyeSBTdGVwLiIsICJhYm91dCI6ICJUaGUgcm9hZCB0byBwYXJlbnRob29kIGNhbiBmZWVsIGxvbmcgYW5kIGVtb3Rpb25hbC4gT3VyIEZlcnRpbGl0eSAmIFJlc2VhcmNoIENlbnRlciBvZmZlcnMgY29tcGxldGUgZmVydGlsaXR5IGNhcmUsIGZyb20gZmlyc3QgdGVzdHMgdG8gSVZGLCB3aXRoIGNsZWFyIGFkdmljZSBhbmQgZW1vdGlvbmFsIHN1cHBvcnQgZm9yIGJvdGggcGFydG5lcnMuIiwgInNlcnZpY2VzIjogWyJGZXJ0aWxpdHkgY2hlY2stdXAgZm9yIGJvdGggcGFydG5lcnM6IGhvcm1vbmUgdGVzdHMsIHVsdHJhc291bmQgYW5kIHNlbWVuIGFuYWx5c2lzIiwgIk92dWxhdGlvbiBpbmR1Y3Rpb24gYW5kIGZvbGxpY2xlIG1vbml0b3JpbmciLCAiSVVJIChpbnRyYXV0ZXJpbmUgaW5zZW1pbmF0aW9uKSIsICJJVkYgYW5kIElDU0kgKFwidGVzdCB0dWJlIGJhYnlcIikiLCAiRWdnLCBzcGVybSBhbmQgZW1icnlvIGZyZWV6aW5nIiwgIk1hbGUgaW5mZXJ0aWxpdHkgdHJlYXRtZW50LCB3aXRoIFVyb2xvZ3kgc3VwcG9ydCIsICJDb3Vuc2VsaW5nIGJlZm9yZSBhbmQgZHVyaW5nIHRyZWF0bWVudCJdLCAiY29uZGl0aW9ucyI6IFsiUENPUyBhbmQgaXJyZWd1bGFyIG92dWxhdGlvbiIsICJCbG9ja2VkIG9yIGRhbWFnZWQgdHViZXMiLCAiRW5kb21ldHJpb3NpcyIsICJVbmV4cGxhaW5lZCBvciBhZ2UtcmVsYXRlZCBpbmZlcnRpbGl0eSIsICJMb3cgc3Blcm0gY291bnQgb3IgbW90aWxpdHksIGF6b29zcGVybWlhIiwgIlJlcGVhdGVkIG1pc2NhcnJpYWdlIiwgIkZhaWxlZCBJVUkgb3IgSVZGIl0sICJmYXFzIjogW3sicSI6ICJTaG91bGQgYm90aCBwYXJ0bmVycyBjb21lPyIsICJhIjogIlllcy4gSW5mZXJ0aWxpdHkgY2FuIGNvbWUgZnJvbSBlaXRoZXIgcGFydG5lciwgc28gYm90aCBzaG91bGQgYmUgdGVzdGVkLiJ9LCB7InEiOiAiV2hhdCBpcyB0aGUgY29zdCBvZiBJVkY/IiwgImEiOiAiSXQgZGVwZW5kcyBvbiB0aGUgdHJlYXRtZW50IHBsYW4uIFlvdSB3aWxsIGdldCBhIHdyaXR0ZW4gZXN0aW1hdGUgYmVmb3JlIHN0YXJ0aW5nLiJ9LCB7InEiOiAiSXMgc3VjY2VzcyBndWFyYW50ZWVkPyIsICJhIjogIk5vIHRyZWF0bWVudCBjYW4gZ3VhcmFudGVlIHByZWduYW5jeS4gWW91ciBkb2N0b3Igd2lsbCBleHBsYWluIHlvdXIgY2hhbmNlcyBob25lc3RseSBiYXNlZCBvbiB5b3VyIGFnZSBhbmQgdGVzdHMuIn1dLCAiY2xvc2luZyI6ICJSZWFkeSB0byB0YWxrPyBCb29rIGEgY29uc3VsdGF0aW9uIG9yIGNhbGwgMTA2OTkuIn0sIHsiZG9jX25hbWUiOiAiSHlwb3NwYWRpYXMgQ2VudGVyIiwgInRpdGxlIjogIkh5cG9zcGFkaWFzIENlbnRlciIsICJzbHVnIjogImh5cG9zcGFkaWFzLWNlbnRlciIsICJjYXJkX2xpbmUiOiAiUGxhbm5lZCBzdXJnaWNhbCBjYXJlIGZvciBjaGlsZHJlbiB3aXRoIGh5cG9zcGFkaWFzIGFuZCBvdGhlciBjaGlsZCBzdXJnZXJ5IG5lZWRzLiIsICJpbWFnZSI6ICIvYXNzZXRzL2ltYWdlcy9jZW50ZXItcm9vbS5qcGciLCAiZGVwYXJ0bWVudCI6IG51bGwsICJzdWJsaW5lIjogIkV4cGVydCwgR2VudGxlIENhcmUgZm9yIFlvdXIgQ2hpbGQuIiwgImFib3V0IjogIkh5cG9zcGFkaWFzIGlzIGEgYmlydGggY29uZGl0aW9uIGluIGJveXMgd2hlcmUgdGhlIHVyaW5lIG9wZW5pbmcgaXMgbm90IGF0IHRoZSB0aXAgb2YgdGhlIHBlbmlzLiBPdXIgSHlwb3NwYWRpYXMgQ2VudGVyIG9mZmVycyBvcmdhbml6ZWQgY2FyZSBmcm9tIGRpYWdub3NpcyB0byBzdXJnZXJ5IGFuZCBmb2xsb3ctdXAsIGxlZCBieSBleHBlcmllbmNlZCBwZWRpYXRyaWMgc3VyZ2VvbnMuIiwgInNlcnZpY2VzIjogWyJQbGFubmVkIHRyZWF0bWVudCBwcm90b2NvbHMgZm9yIGVhY2ggY2hpbGQiLCAiU3VyZ2VyeSBmb3IgZmlyc3QtdGltZSBhbmQgcmVwZWF0IChyZWRvKSBoeXBvc3BhZGlhcywgZGlzdGFsIGFuZCBwcm94aW1hbCB0eXBlcyIsICJDaGlsZC1mcmllbmRseSBPVCwgd2FyZCBhbmQgT1BEIiwgIkNvbXB1dGVyaXplZCByZWNvcmRzIGFuZCByZWd1bGFyIGZvbGxvdy11cCIsICJBZmZvcmRhYmxlIHBhY2thZ2VzLCB3aXRoIHN1cHBvcnQgZm9yIGZhbWlsaWVzIGluIG5lZWQiLCAiQ2FyZSBmb3Igb3RoZXIgY2hpbGQgc3VyZ2VyeSBwcm9ibGVtczogaGVybmlhLCBoeWRyb2NlbGUsIHVuZGVzY2VuZGVkIHRlc3RpcywgYXBwZW5kaWNpdGlzLCJdLCAiY29uZGl0aW9ucyI6IFsiRGlzdGFsIGFuZCBwcm94aW1hbCBoeXBvc3BhZGlhcyIsICJGYWlsZWQgZWFybGllciByZXBhaXIiLCAiVW5kZXNjZW5kZWQgdGVzdGlzIiwgIkhlcm5pYSBhbmQgaHlkcm9jZWxlIiwgIk90aGVyIGJpcnRoIGRlZmVjdHMiXSwgImZhcXMiOiBbeyJxIjogIldoYXQgaXMgdGhlIHJpZ2h0IGFnZSBmb3Igc3VyZ2VyeT8iLCAiYSI6ICJVc3VhbGx5IGJldHdlZW4gNiBhbmQgMTggbW9udGhzLCBidXQgeW91ciBzdXJnZW9uIHdpbGwgYWR2aXNlIGZvciB5b3VyIGNoaWxkLiJ9LCB7InEiOiAiV2lsbCBteSBjaGlsZCBuZWVkIG1vcmUgdGhhbiBvbmUgb3BlcmF0aW9uPyIsICJhIjogIk1vc3QgbmVlZCBvbmU7IHNvbWUgY29tcGxleCBjYXNlcyBuZWVkIHR3byBzdGFnZXMuIn0sIHsicSI6ICJIb3cgbG9uZyBpcyB0aGUgaG9zcGl0YWwgc3RheT8iLCAiYSI6ICJVc3VhbGx5IGEgZmV3IGRheXMuIn1dLCAiY2xvc2luZyI6ICJCb29rIGEgY29uc3VsdGF0aW9uIHdpdGggb3VyIHBlZGlhdHJpYyBzdXJnZW9uIG9yIGNhbGwgMTA2OTkuIn0sIHsiZG9jX25hbWUiOiAiTGFzZXIgJiBQcm9jdG9sb2d5IFN1cmdlcnkgQ2VudGVyIiwgInRpdGxlIjogIkxhc2VyICYgUHJvY3RvbG9neSBTdXJnZXJ5IENlbnRlciIsICJzbHVnIjogImxhc2VyLXByb2N0b2xvZ3ktc3VyZ2VyeS1jZW50ZXIiLCAiY2FyZF9saW5lIjogIkxhc2VyIHRyZWF0bWVudCBmb3IgcGlsZXMsIGZpc3N1cmUsIGZpc3R1bGEgYW5kIHBpbG9uaWRhbCBzaW51cy4iLCAiaW1hZ2UiOiAiL2Fzc2V0cy9pbWFnZXMvY2VudGVyLXJvb20uanBnIiwgImRlcGFydG1lbnQiOiAiY29sb3JlY3RhbC1zdXJnZXJ5IiwgInN1YmxpbmUiOiAiR2VudGxlIExhc2VyIFRyZWF0bWVudC4gRmFzdGVyIFJlY292ZXJ5LiIsICJhYm91dCI6ICJQaWxlcywgZmlzc3VyZSBhbmQgZmlzdHVsYSBhcmUgY29tbW9uIGFuZCB0cmVhdGFibGUuIE91ciBMYXNlciAmIFByb2N0b2xvZ3kgU3VyZ2VyeSBDZW50ZXIgdXNlcyBsYXNlciBhbmQgb3RoZXIgbWluaW1hbGx5IGludmFzaXZlIG1ldGhvZHMgZm9yIGxlc3MgcGFpbiwgbGl0dGxlIGJsZWVkaW5nIGFuZCBhIHF1aWNrIHJldHVybiB0byBub3JtYWwgbGlmZSwgd2l0aCBmdWxsIHByaXZhY3kuIiwgInNlcnZpY2VzIjogWyJMYXNlciB0cmVhdG1lbnQgZm9yIHBpbGVzIChoZW1vcnJob2lkcykiLCAiTGFzZXIgYW5kIHN1cmdpY2FsIHRyZWF0bWVudCBmb3IgZmlzc3VyZSIsICJMYXNlciB0cmVhdG1lbnQgZm9yIGZpc3R1bGEgKEZpTGFDKSIsICJQaWxvbmlkYWwgc2ludXMgdHJlYXRtZW50IiwgIlN0YXBsZXIgc3VyZ2VyeSB3aGVuIG5lZWRlZCIsICJQcm9jdG9zY29weSBhbmQgY29sb25vc2NvcHkiXSwgImNvbmRpdGlvbnMiOiBbIlBpbGVzIiwgIkFuYWwgZmlzc3VyZSIsICJBbmFsIGZpc3R1bGEiLCAiUGlsb25pZGFsIHNpbnVzIiwgIlBlcmlhbmFsIGFic2Nlc3MiXSwgImZhcXMiOiBbeyJxIjogIklzIGxhc2VyIHRyZWF0bWVudCBwYWluZnVsPyIsICJhIjogIk1vc3QgcGF0aWVudHMgaGF2ZSBtdWNoIGxlc3MgcGFpbiB0aGFuIHdpdGggdHJhZGl0aW9uYWwgc3VyZ2VyeS4ifSwgeyJxIjogIldoZW4gY2FuIEkgZ28gaG9tZT8iLCAiYSI6ICJVc3VhbGx5IHRoZSBzYW1lIG9yIG5leHQgZGF5LiJ9LCB7InEiOiAiQ2FuIHBpbGVzIGNvbWUgYmFjaz8iLCAiYSI6ICJEaWV0IHdpdGggZmliZXIsIHdhdGVyIGFuZCBnb29kIHRvaWxldCBoYWJpdHMgbG93ZXIgdGhlIGNoYW5jZS4ifV0sICJjbG9zaW5nIjogIkRvIG5vdCBzdWZmZXIgaW4gc2lsZW5jZS4gQm9vayBhIHByaXZhdGUgY29uc3VsdGF0aW9uIG9yIGNhbGwgMTA2OTkuIn0sIHsiZG9jX25hbWUiOiAiUGxhc3RpYywgQWVzdGhldGljICYgTGFzZXIgU3VyZ2VyeSBDZW50ZXIiLCAidGl0bGUiOiAiUGxhc3RpYywgQWVzdGhldGljICYgTGFzZXIgU3VyZ2VyeSBDZW50ZXIiLCAic2x1ZyI6ICJwbGFzdGljLWFlc3RoZXRpYy1sYXNlci1zdXJnZXJ5LWNlbnRlciIsICJjYXJkX2xpbmUiOiAiUmVjb25zdHJ1Y3RpdmUsIGNvc21ldGljIGFuZCBsYXNlciB0cmVhdG1lbnQgZm9yIGZhY2UsIGJvZHkgYW5kIHNraW4uIiwgImltYWdlIjogIi9hc3NldHMvaW1hZ2VzL2NlbnRlci1hZXN0aGV0aWMuanBnIiwgImRlcGFydG1lbnQiOiAicGxhc3RpYy1hZXN0aGV0aWMtbGFzZXItc3VyZ2VyeSIsICJzdWJsaW5lIjogIk5hdHVyYWwgUmVzdWx0cywgU2FmZWx5IERlbGl2ZXJlZC4iLCAiYWJvdXQiOiAiT3VyIENlbnRlciBvZmZlcnMgcmVjb25zdHJ1Y3RpdmUsIGNvc21ldGljIGFuZCBsYXNlciB0cmVhdG1lbnRzIHdpdGggYSBmb2N1cyBvbiBzYWZldHkgYW5kIG5hdHVyYWwtbG9va2luZyByZXN1bHRzLiBFdmVyeSBwbGFuIHN0YXJ0cyB3aXRoIGFuIGhvbmVzdCBkaXNjdXNzaW9uIG9mIHdoYXQgaXMgcG9zc2libGUuIiwgInNlcnZpY2VzIjogWyJSZWNvbnN0cnVjdGl2ZSBzdXJnZXJ5IGFmdGVyIGJ1cm4sIGluanVyeSwgY2FuY2VyIG9yIGJpcnRoIGRlZmVjdHMiLCAiU2NhciByZXZpc2lvbiBhbmQga2Vsb2lkIHRyZWF0bWVudCIsICJOb24tc3VyZ2ljYWwgdHJlYXRtZW50OiBCb3RveCwgZmlsbGVycywgdGhyZWFkIGxpZnQiLCAiTGFzZXIgZm9yIHNraW4gcmVzdXJmYWNpbmcsIGhhaXIgcmVtb3ZhbCwgcGlnbWVudGF0aW9uLCBhY25lIHNjYXJzIiwgIlNraW4gY2FyZTogY2hlbWljYWwgcGVlbCwgbWljcm9kZXJtYWJyYXNpb24iXSwgImNvbmRpdGlvbnMiOiBbIkJ1cm4gY29udHJhY3R1cmUgYW5kIHNjYXJzIiwgIkNsZWZ0IGxpcCBhbmQgcGFsYXRlIiwgIkFjbmUgc2NhcnMgYW5kIHBpZ21lbnRhdGlvbiIsICJVbndhbnRlZCBoYWlyIiwgIkV4Y2VzcyBmYXQgb3IgbG9vc2Ugc2tpbiIsICJBZ2UtcmVsYXRlZCBsaW5lcyBhbmQgdm9sdW1lIGxvc3MiXSwgImZhcXMiOiBbeyJxIjogIldpbGwgdGhlIHJlc3VsdCBsb29rIG5hdHVyYWw/IiwgImEiOiAiT3VyIGFpbSBpcyBhIG5hdHVyYWwgcmVzdWx0LiBZb3VyIHN1cmdlb24gd2lsbCBzaG93IHdoYXQgaXMgcmVhbGlzdGljLiJ9LCB7InEiOiAiSG93IGxvbmcgaXMgcmVjb3Zlcnk/IiwgImEiOiAiRnJvbSBhIGZldyBkYXlzIGZvciBsYXNlciBhbmQgbWlub3Igd29yayB0byBzZXZlcmFsIHdlZWtzIGZvciBtYWpvciBzdXJnZXJ5LiJ9LCB7InEiOiAiQXJlIGJlZm9yZS1hbmQtYWZ0ZXIgcGhvdG9zIHNob3duPyIsICJhIjogIk9ubHkgd2l0aCB0aGUgcGF0aWVudCdzIHdyaXR0ZW4gY29uc2VudC4ifV0sICJjbG9zaW5nIjogIkJvb2sgYSBwcml2YXRlIGNvbnN1bHRhdGlvbiBvciBjYWxsIDEwNjk5LiJ9LCB7ImRvY19uYW1lIjogIlN0cm9rZSAmIE5ldXJvIFJlaGFiaWxpdGF0aW9uIENlbnRlciIsICJ0aXRsZSI6ICJTdHJva2UgJiBOZXVybyBSZWhhYmlsaXRhdGlvbiBDZW50ZXIiLCAic2x1ZyI6ICJzdHJva2UtbmV1cm8tcmVoYWJpbGl0YXRpb24tY2VudGVyIiwgImNhcmRfbGluZSI6ICJGYXN0IHN0cm9rZSBjYXJlIGFuZCByZWhhYmlsaXRhdGlvbiB0byByZWdhaW4gbW92ZW1lbnQgYW5kIGluZGVwZW5kZW5jZS4iLCAiaW1hZ2UiOiAiL2Fzc2V0cy9pbWFnZXMvY2VudGVyLXJvb20uanBnIiwgImRlcGFydG1lbnQiOiAibmV1cm8tbWVkaWNpbmUiLCAic3VibGluZSI6ICJJbiBTdHJva2UsIEV2ZXJ5IE1pbnV0ZSBDb3VudHMuIiwgImFib3V0IjogIk91ciBTdHJva2UgJiBOZXVybyBSZWhhYmlsaXRhdGlvbiBDZW50ZXIgYnJpbmdzIHRvZ2V0aGVyIGVtZXJnZW5jeSBzdHJva2UgY2FyZSwgbmV1cm9sb2d5LCBuZXVyb3N1cmdlcnkgYW5kIHJlaGFiaWxpdGF0aW9uLiBXZSBhY3QgZmFzdCBpbiB0aGUgZmlyc3QgaG91cnMsIHRoZW4gaGVscCBwYXRpZW50cyByZWdhaW4gbW92ZW1lbnQsIHNwZWVjaCBhbmQgaW5kZXBlbmRlbmNlLiBTdHJva2Ugd2FybmluZyBzaWducyAoQkUgRkFTVCkg4oCiIEJhbGFuY2UgbG9zcyDigKIgRXllcyAoc3VkZGVuIHZpc2lvbiBsb3NzKSDigKIgRmFjZSBkcm9vcGluZyDigKIgQXJtIG9yIGxlZyB3ZWFrbmVzcyDigKIgU3BlZWNoIGRpZmZpY3VsdHkg4oCiIFRpbWUg4oCUIGNhbGwgMTA2OTkgb3IgY29tZSB0byBFbWVyZ2VuY3kgbm93LiIsICJzZXJ2aWNlcyI6IFsiMjQvNyBFbWVyZ2VuY3kgd2l0aCBDVCBzY2FuIGZvciBzdHJva2UiLCAiQ2xvdC1kaXNzb2x2aW5nIHRyZWF0bWVudCAodGhyb21ib2x5c2lzKSBmb3Igc3VpdGFibGUgcGF0aWVudHMiLCAiU3Ryb2tlIHVuaXQgYW5kIElDVSBjYXJlIiwgIk5ldXJvc3VyZ2VyeSBmb3IgYnJhaW4gYmxlZWQsIHdpdGggY2F0aCBsYWIgYW5kIEMtYXJtIHN1cHBvcnQiLCAiUGh5c2lvdGhlcmFweSwgb2NjdXBhdGlvbmFsIGFuZCBzcGVlY2ggdGhlcmFweSIsICJTd2FsbG93aW5nIGFzc2Vzc21lbnQgYW5kIGNhcmUiLCAiRmFtaWx5IHRyYWluaW5nIGZvciBob21lIGNhcmUiXSwgImNvbmRpdGlvbnMiOiBbIlN0cm9rZSAoY2xvdCBhbmQgYmxlZWQpIiwgIldlYWtuZXNzIG9yIHBhcmFseXNpcyBhZnRlciBzdHJva2UiLCAiU3BlZWNoIGFuZCBzd2FsbG93aW5nIHByb2JsZW1zIiwgIlJlY292ZXJ5IGFmdGVyIGJyYWluIG9yIHNwaW5lIGluanVyeSIsICJCYWxhbmNlIGFuZCB3YWxraW5nIHByb2JsZW1zIl0sICJmYXFzIjogW3sicSI6ICJIb3cgZmFzdCBtdXN0IGEgc3Ryb2tlIHBhdGllbnQgYXJyaXZlPyIsICJhIjogIkFzIGZhc3QgYXMgcG9zc2libGUuIENsb3QtZGlzc29sdmluZyBtZWRpY2luZSB3b3JrcyBvbmx5IHdpdGhpbiBhIGZldyBob3VycyBvZiB0aGUgZmlyc3Qgc2lnbi4ifSwgeyJxIjogIldoZW4gZG9lcyByZWhhYiBzdGFydD8iLCAiYSI6ICJVc3VhbGx5IHdpdGhpbiBkYXlzLCBvbmNlIHRoZSBwYXRpZW50IGlzIHN0YWJsZS4ifSwgeyJxIjogIkNhbiB3ZSBkbyB0aGVyYXB5IGF0IGhvbWU/IiwgImEiOiAiWWVzLCBpbiBzZWxlY3RlZCBjYXNlczsgd2UgYWxzbyB0cmFpbiBmYW1pbHkgbWVtYmVycy4ifV0sICJjbG9zaW5nIjogIlN0cm9rZSBpcyBhbiBlbWVyZ2VuY3kuIENhbGwgMTA2OTkuIn0sIHsiZG9jX25hbWUiOiAiQ2FuY2VyIENhcmUgQ2VudGVyIiwgInRpdGxlIjogIkNhbmNlciBDYXJlIENlbnRlciIsICJzbHVnIjogImNhbmNlci1jYXJlLWNlbnRlciIsICJjYXJkX2xpbmUiOiAiRGlhZ25vc2lzLCBjaGVtb3RoZXJhcHksIHN1cmdlcnkgYW5kIHN1cHBvcnRpdmUgY2FyZSwgcGxhbm5lZCBieSBvbmUgdGVhbS4iLCAiaW1hZ2UiOiAiL2Fzc2V0cy9pbWFnZXMvY2VudGVyLW9uY29sb2d5LmpwZyIsICJkZXBhcnRtZW50IjogIm9uY29sb2d5IiwgInN1YmxpbmUiOiAiT25lIFRlYW0sIE9uZSBQbGFuLCBUaHJvdWdoIEV2ZXJ5IFN0ZXAuIiwgImFib3V0IjogIk91ciBDYW5jZXIgQ2FyZSBDZW50ZXIgYnJpbmdzIG9uY29sb2dpc3RzLCBjYW5jZXIgc3VyZ2VvbnMsIGhlbWF0b2xvZ2lzdHMsIHBhdGhvbG9naXN0cyBhbmQgcmFkaW9sb2dpc3RzIHRvZ2V0aGVyLCBzbyBlYWNoIHBhdGllbnQgZ2V0cyBvbmUgY2xlYXIgdHJlYXRtZW50IHBsYW4gYW5kIHN1cHBvcnQgZm9yIHRoZSB3aG9sZSBmYW1pbHkuIiwgInNlcnZpY2VzIjogWyJEaWFnbm9zaXMgYW5kIHN0YWdpbmc6IGJpb3BzeSwgaW1hZ2luZyBhbmQgbGFiIHRlc3RzIiwgIkNoZW1vdGhlcmFweSBhbmQgdGFyZ2V0ZWQgdGhlcmFweSBpbiBkYXkgY2FyZSIsICJDYW5jZXIgc3VyZ2VyeSIsICJCbG9vZCBjYW5jZXIgY2FyZSBmb3IgYWR1bHRzIGFuZCBjaGlsZHJlbiIsICJQYWluIGNvbnRyb2wgYW5kIHBhbGxpYXRpdmUgY2FyZSIsICJDb3Vuc2VsaW5nLCBudXRyaXRpb24gYW5kIHJlaGFiaWxpdGF0aW9uIHN1cHBvcnQiLCAiUmFkaW90aGVyYXB5IGFycmFuZ2VkIHdpdGggcGFydG5lciBjZW50ZXJzIl0sICJjb25kaXRpb25zIjogWyJCcmVhc3QsIGx1bmcsIGJvd2VsLCBzdG9tYWNoLCBsaXZlciwgcHJvc3RhdGUgYW5kIGd5bmFlIGNhbmNlcnMiLCAiSGVhZCBhbmQgbmVjayBjYW5jZXJzIiwgIkxldWtlbWlhLCBseW1waG9tYSwgbXllbG9tYSIsICJDaGlsZGhvb2QgY2FuY2VycyJdLCAiZmFxcyI6IFt7InEiOiAiQ2FuIEkgZ2V0IGEgc2Vjb25kIG9waW5pb24/IiwgImEiOiAiWWVzLiBCcmluZyBhbGwgcmVwb3J0cywgc2xpZGVzIGFuZCBzY2Fucy4ifSwgeyJxIjogIkhvdyBsb25nIGRvZXMgYSBjaGVtb3RoZXJhcHkgc2Vzc2lvbiB0YWtlPyIsICJhIjogIlVzdWFsbHkgYSBmZXcgaG91cnMgaW4gZGF5IGNhcmU7IHlvdSBnbyBob21lIHRoZSBzYW1lIGRheS4ifSwgeyJxIjogIklzIHN1cHBvcnQgZ2l2ZW4gZm9yIHRoZSBmYW1pbHk/IiwgImEiOiAiWWVzLCBjb3Vuc2VsaW5nIGFuZCBndWlkYW5jZSBhcmUgcGFydCBvZiBjYXJlLiJ9XSwgImNsb3NpbmciOiAiVGFsayB0byBvdXIgY2FuY2VyIHRlYW0uIEJvb2sgYSBjb25zdWx0YXRpb24gb3IgY2FsbCAxMDY5OS4ifSwgeyJkb2NfbmFtZSI6ICJIZXBhdG9iaWxpYXJ5ICYgUGFuY3JlYXRpYyAoSFBCKSBTdXJnZXJ5IENlbnRlciIsICJ0aXRsZSI6ICJIZXBhdG9iaWxpYXJ5ICYgUGFuY3JlYXRpYyAoSFBCKSBTdXJnZXJ5IENlbnRlciIsICJzbHVnIjogImhlcGF0b2JpbGlhcnktcGFuY3JlYXRpYy1zdXJnZXJ5LWNlbnRlciIsICJjYXJkX2xpbmUiOiAiU3BlY2lhbGlzdCBzdXJnZXJ5IGZvciBsaXZlciwgZ2FsbGJsYWRkZXIsIGJpbGUgZHVjdCBhbmQgcGFuY3JlYXMuIiwgImltYWdlIjogIi9hc3NldHMvaW1hZ2VzL2NlbnRlci1yb29tLmpwZyIsICJkZXBhcnRtZW50IjogImhlcGF0b2JpbGlhcnktcGFuY3JlYXRpYy1zdXJnZXJ5IiwgInN1YmxpbmUiOiAiU3BlY2lhbGlzdCBDYXJlIGZvciBMaXZlciwgQmlsZSBEdWN0IGFuZCBQYW5jcmVhcy4iLCAiYWJvdXQiOiAiRGlzZWFzZXMgb2YgdGhlIGxpdmVyLCBnYWxsYmxhZGRlciwgYmlsZSBkdWN0cyBhbmQgcGFuY3JlYXMgb2Z0ZW4gbmVlZCBjYXJlZnVsIHBsYW5uaW5nLiBPdXIgSFBCIENlbnRlciBicmluZ3Mgc3VyZ2VvbnMsIGxpdmVyIGFuZCBndXQgc3BlY2lhbGlzdHMsIG9uY29sb2dpc3RzIGFuZCByYWRpb2xvZ2lzdHMgdG9nZXRoZXIsIGZyb20gZGlhZ25vc2lzIHRvIHJlY292ZXJ5LiIsICJzZXJ2aWNlcyI6IFsiRGlhZ25vc2lzOiB1bHRyYXNvdW5kLCBDVCwgTVJJL01SQ1AsIGVuZG9zY29weSBhbmQgbGFiIHRlc3RzIiwgIkdhbGxibGFkZGVyIGFuZCBiaWxlIGR1Y3Qgc3VyZ2VyeSwgb3BlbiBhbmQgbGFwYXJvc2NvcGljIiwgIkxpdmVyIHJlc2VjdGlvbiIsICJXaGlwcGxlIG9wZXJhdGlvbiBhbmQgb3RoZXIgcGFuY3JlYXMgc3VyZ2VyeSIsICJDYW5jZXIgY2FyZSBjb21iaW5pbmcgc3VyZ2VyeSBhbmQgY2hlbW90aGVyYXB5IiwgIklDVSBhbmQgU3VyZ2ljYWwgSERVIGNhcmUgYWZ0ZXIgbWFqb3Igc3VyZ2VyeSIsICJDb3Vuc2VsaW5nIGFuZCBhZnRlcmNhcmUiXSwgImNvbmRpdGlvbnMiOiBbIkdhbGxzdG9uZXMgYW5kIGJpbGUgZHVjdCBzdG9uZXMiLCAiTGl2ZXIgY3lzdHMgYW5kIHR1bW9ycyIsICJMaXZlciBjYW5jZXIiLCAiUGFuY3JlYXRpdGlzLCBwYW5jcmVhdGljIGN5c3RzIGFuZCBzdG9uZXMiLCAiUGFuY3JlYXMgYW5kIGJpbGUgZHVjdCBjYW5jZXIiLCAiQmlsZSBkdWN0IGluanVyeSJdLCAiZmFxcyI6IFt7InEiOiAiSG93IGxvbmcgaXMgdGhlIHN0YXkgYWZ0ZXIgbWFqb3IgSFBCIHN1cmdlcnk/IiwgImEiOiAiVXN1YWxseSA14oCTMTQgZGF5cy4ifSwgeyJxIjogIklzIGtleWhvbGUgc3VyZ2VyeSBwb3NzaWJsZT8iLCAiYSI6ICJZZXMsIGZvciBtYW55IGdhbGxibGFkZGVyIGFuZCBzb21lIGJpbGUgZHVjdCBvcGVyYXRpb25zLiJ9LCB7InEiOiAiV2hhdCBjYW4gSSBkbyB0byBwcmVwYXJlPyIsICJhIjogIkVhdCB3ZWxsLCBzdG9wIHNtb2tpbmcsIGFuZCBrZWVwIHN1Z2FyIGFuZCBCUCB1bmRlciBjb250cm9sLiJ9XSwgImNsb3NpbmciOiAiQm9vayBhIGNvbnN1bHRhdGlvbiBvciBjYWxsIDEwNjk5LiJ9XQ=='), true);
if (! is_array($CENTRES) || count($CENTRES) !== 7) { echo "payload error\n"; exit(1); }

$now = now();
$stats = ["created"=>0,"updated"=>0,"retired"=>0,"content"=>0,"hub"=>0];

/* ---------------------------------------------------------------- centres */
$keepIds = [];
foreach ($CENTRES as $i => $c) {
    $row = DB::table("centres")->where("slug", $c["slug"])->first();
    $payload = $row && $row->payload ? json_decode($row->payload, true) : [];
    if (! is_array($payload)) $payload = [];
    $payload["subline"]   = $c["subline"];
    $payload["card_line"] = $c["card_line"];

    $fields = [
        "title"       => $c["title"],
        "description" => $c["about"],
        "body"        => $c["about"],
        "image"       => $c["image"],
        "link_url"    => $c["department"]
            ? "/departments/".$c["department"]
            : "/centers-of-excellence/".$c["slug"],
        "link_label"  => "Explore Center",
        "sort_order"  => ($i + 1) * 10,
        "is_active"   => 1,
        "payload"     => json_encode($payload, JSON_UNESCAPED_UNICODE),
        "updated_at"  => $now,
    ];

    if ($row) {
        DB::table("centres")->where("id", $row->id)->update($fields);
        $id = $row->id;
        $stats["updated"]++;
    } else {
        $id = DB::table("centres")->insertGetId($fields + ["slug"=>$c["slug"], "created_at"=>$now]);
        $stats["created"]++;
    }
    $keepIds[] = $id;

    /* ------------------------------------------------------ centre blocks */
    DB::table("centre_contents")->where("centre_id", $id)->where("type", "service")->delete();
    DB::table("centre_contents")->where("centre_id", $id)->where("type", "need")->delete();
    DB::table("centre_contents")->where("centre_id", $id)->where("type", "faq")->delete();

    $sort = 10;
    foreach ($c["conditions"] as $text) {
        DB::table("centre_contents")->insert([
            "centre_id"=>$id, "type"=>"need", "title"=>$text, "body"=>null,
            "sort_order"=>$sort, "is_active"=>1, "created_at"=>$now, "updated_at"=>$now,
        ]);
        $sort += 10; $stats["content"]++;
    }
    $sort = 10;
    foreach ($c["services"] as $text) {
        DB::table("centre_contents")->insert([
            "centre_id"=>$id, "type"=>"service", "title"=>$text, "body"=>null,
            "sort_order"=>$sort, "is_active"=>1, "created_at"=>$now, "updated_at"=>$now,
        ]);
        $sort += 10; $stats["content"]++;
    }
    $sort = 10;
    foreach ($c["faqs"] as $f) {
        DB::table("centre_contents")->insert([
            "centre_id"=>$id, "type"=>"faq", "title"=>$f["q"], "body"=>$f["a"],
            "sort_order"=>$sort, "is_active"=>1, "created_at"=>$now, "updated_at"=>$now,
        ]);
        $sort += 10; $stats["content"]++;
    }

    /* the closing line the doc gives each centre */
    $payload["closing_line"] = $c["closing"];
    DB::table("centres")->where("id", $id)
        ->update(["payload" => json_encode($payload, JSON_UNESCAPED_UNICODE)]);
}

/* ------------------------------------------------- retire the old six rows */
$retired = DB::table("centres")->whereNotIn("id", $keepIds)->where("is_active", 1)
    ->update(["is_active"=>0, "updated_at"=>$now]);
$stats["retired"] = $retired;

/* --------------------------------------------------------- hub page copy */
$hub = [
    "centres.hero" => [
        "badge"    => "AMZ CENTERS OF EXCELLENCE",
        "title"    => "Focused Expertise. Exceptional Care.",
        "subtitle" => "Each Center brings experienced specialists, the right tests and treatment together around one need, from first visit to follow-up.",
        "payload"  => [
            "items" => [
                ["icon"=>"shield","title"=>"Focused expertise"],
                ["icon"=>"users","title"=>"Coordinated teams"],
                ["icon"=>"heart","title"=>"Patient-first care"],
            ],
            "overlay_kicker" => "A coordinated care experience",
            "overlay_body"   => "One Center connects the specialists, services and support you need for one problem.",
        ],
    ],
    "centres.difference" => [
        "badge"    => "A CLEARER CARE MODEL",
        "title"    => "What Makes a Center of Excellence Different?",
        "subtitle" => "A Center brings focused expertise and coordinated care together around one area of health.",
        "payload"  => ["items"=>[
            ["icon"=>"target","title"=>"Focused Expertise","body"=>"Care is organized around one specific need, not a general list."],
            ["icon"=>"users","title"=>"Specialist Team","body"=>"The right specialists work together on your care."],
            ["icon"=>"sparkles","title"=>"Advanced Care","body"=>"Special services and equipment for that area of care."],
            ["icon"=>"layers","title"=>"Coordinated Journey","body"=>"One clear path from consultation to follow-up."],
        ]],
    ],
    "centres.explore" => [
        "badge"    => "FOCUSED EXPERTISE",
        "title"    => "Explore Our Centers of Excellence",
        "subtitle" => "Find specialized care designed around specific health needs.",
    ],
    "centres.needs" => [
        "badge"    => "START WITH YOUR NEED",
        "title"    => "Looking for Specialized Care?",
        "subtitle" => "Start with what you need help with.",
    ],
    "centres.journey" => [
        "badge"    => "MORE THAN A DEPARTMENT",
        "title"    => "Expertise, Connected Around You.",
        "subtitle" => "A Center brings the right skills together around one patient journey.",
        "payload"  => [
            "footnote" => "One Coordinated Care Experience",
            "items" => [
                ["icon"=>"users","title"=>"Specialists"],
                ["icon"=>"activity","title"=>"Diagnostics"],
                ["icon"=>"heart-pulse","title"=>"Treatment"],
                ["icon"=>"refresh","title"=>"Follow-up"],
            ],
        ],
    ],
    "centres.path" => [
        "badge"    => "YOUR JOURNEY",
        "title"    => "Your Journey With AMZ",
        "payload"  => ["items"=>[
            ["number"=>"01","title"=>"Explore Your Care","body"=>"Learn what the Center offers."],
            ["number"=>"02","title"=>"Choose a Specialist","body"=>"Find the right specialist profile."],
            ["number"=>"03","title"=>"Book an Appointment","body"=>"Book online or call 10699."],
            ["number"=>"04","title"=>"Receive Personalized Care","body"=>"Discuss your needs with your care team."],
            ["number"=>"05","title"=>"Follow-up & Recovery","body"=>"Continue with your next step."],
        ]],
    ],
    "centres.specialists" => [
        "badge"    => "HUMAN EXPERTISE",
        "title"    => "Meet the Specialists",
        "subtitle" => "Specialists who work within our Centers of Excellence.",
    ],
    "centres.services" => [
        "title"    => "Specialized Care & Services",
        "subtitle" => "Services available through the featured Center.",
    ],
    "centres.cta" => [
        "badge"    => "YOUR NEXT STEP",
        "title"    => "Ready to Find the Right Care?",
        "subtitle" => "Connect with an AMZ specialist and take the next step with confidence.",
        "primary_button_text"   => "Explore Centers",
        "primary_button_url"    => "#centers",
        "secondary_button_text" => "Book Appointment",
        "secondary_button_url"  => "/appointments/book",
    ],
    "centres.urgent" => [
        "title"    => "Need Urgent Medical Care?",
        "subtitle" => "Severe chest pain, breathing trouble, heavy bleeding, fits, sudden weakness of face, arm or leg, or loss of consciousness? Do not wait for a serial. Call 10699 or come straight to AMZ Emergency.",
    ],
];

$faqs = [
    ["What is a Center of Excellence?", "A dedicated unit where specialists, tests and treatment for one area of care are brought together in one place."],
    ["How is it different from a department?", "A department covers a whole specialty. A Center focuses on one specific need and connects several departments around it."],
    ["Which specialists work within the Center?", "Each Center page lists its specialists. You can view their profiles and book directly."],
    ["What services are available?", "Each Center page lists its services, tests and treatments."],
    ["How do I book an appointment?", "Tap Book Appointment on the Center or doctor page, or call 10699."],
    ["Where are the Centers located?", "All Centers are inside AMZ Hospital, Cha-80/3, Progati Sarani, Uttar Badda, Dhaka-1212. Ask at the front desk for the floor."],
];
$payload = json_decode(DB::table("page_sections")->where("section_key","centres.faq")->value("payload") ?: "{}", true);
$payload["items"] = array_map(fn ($f) => ["title"=>$f[0], "body"=>$f[1]], $faqs);
$hub["centres.faq"] = ["badge"=>"HELPFUL ANSWERS","title"=>"Frequently Asked Questions","payload"=>$payload];

foreach ($hub as $key => $row) {
    $data = ["updated_at" => $now];
    foreach (["badge","title","subtitle","primary_button_text","primary_button_url","secondary_button_text","secondary_button_url"] as $col) {
        if (array_key_exists($col, $row)) $data[$col] = $row[$col];
    }
    if (array_key_exists("payload", $row)) {
        $data["payload"] = json_encode($row["payload"], JSON_UNESCAPED_UNICODE);
    }
    if (DB::table("page_sections")->where("section_key", $key)->exists()) {
        DB::table("page_sections")->where("section_key", $key)->update($data);
        $stats["hub"]++;
    } else {
        echo "  !! no section row: $key\n";
    }
}

/* ------------------------------------- featured-centre chips + side card */
$spot = json_decode(DB::table("page_sections")->where("section_key","centres.spotlight")->value("payload") ?: "{}", true);
$spot["items"] = [
    ["icon"=>"users","title"=>"Experienced Specialists"],
    ["icon"=>"activity","title"=>"IUI, IVF & ICSI"],
    ["icon"=>"heart","title"=>"Privacy and Respect"],
];
DB::table("page_sections")->where("section_key","centres.spotlight")->update([
    "badge" => "FEATURED CENTER",
    "title" => "Fertility & Research (IVF) Center",
    "subtitle" => "Infertility tests, IUI, IVF and ICSI for couples hoping to become parents.",
    "payload" => json_encode($spot, JSON_UNESCAPED_UNICODE),
    "updated_at" => $now,
]);

/* --------------------------------- single centre page shared template copy */
$single = [
    "centres_single.identity" => [
        "badge" => "A CLEARER CARE MODEL",
        "title" => "What Makes This Center of Excellence Different?",
        "subtitle" => "A Center brings focused expertise and coordinated care together around one area of health.",
    ],
    "centres_single.needs" => [
        "badge" => "START WITH YOUR NEED",
        "title" => "Looking for Specialized Care?",
        "subtitle" => "If you have any of these problems, this Center is a good place to start.",
    ],
    "centres_single.about" => [
        "badge" => "ABOUT THIS CENTER",
        "title" => "About the Center",
    ],
    "centres_single.specialists" => [
        "badge" => "HUMAN EXPERTISE",
        "title" => "Meet the Specialists Behind the Center",
        "subtitle" => "Meet the specialists who see patients in this Center.",
    ],
    "centres_single.cta" => [
        "badge" => "YOUR NEXT STEP",
        "title" => "Specialized Care, Designed Around You.",
        "subtitle" => "Connect with the right specialist and take the next step in your care.",
        "primary_button_text" => "Book Appointment",
        "primary_button_url" => "/appointments/book",
        "secondary_button_text" => "Meet Specialists",
        "secondary_button_url" => "#specialists",
    ],
];
foreach ($single as $key => $row) {
    $data = ["updated_at" => $now];
    foreach ($row as $col => $val) $data[$col] = $val;
    if (DB::table("page_sections")->where("section_key", $key)->exists()) {
        DB::table("page_sections")->where("section_key", $key)->update($data);
        $stats["hub"]++;
    } else {
        echo "  !! no section row: $key\n";
    }
}

/* identity cards: the same four the hub uses, per centre template item 2 */
$identity = [
    ["icon"=>"target","title"=>"Focused Expertise","body"=>"Care is organized around one specific need, not a general list."],
    ["icon"=>"users","title"=>"Specialist Team","body"=>"The right specialists work together on your care."],
    ["icon"=>"sparkles","title"=>"Advanced Care","body"=>"Special services and equipment for that area of care."],
    ["icon"=>"layers","title"=>"Coordinated Journey","body"=>"One clear path from consultation to follow-up."],
];
foreach ($keepIds as $id) {
    $r = DB::table("centre_contents")->where("centre_id",$id)->where("type","identity")->first();
    if ($r) {
        DB::table("centre_contents")->where("centre_id",$id)->where("type","identity")->delete();
    }
    $s = 10;
    foreach ($identity as $item) {
        DB::table("centre_contents")->insert([
            "centre_id"=>$id, "type"=>"identity", "title"=>$item["title"], "body"=>$item["body"],
            "icon"=>$item["icon"], "sort_order"=>$s, "is_active"=>1,
            "created_at"=>$now, "updated_at"=>$now,
        ]);
        $s += 10;
    }
}

Cache::flush();
echo "Centres of Excellence written:\n";
foreach ($stats as $k=>$v) echo "  $k = $v\n";
