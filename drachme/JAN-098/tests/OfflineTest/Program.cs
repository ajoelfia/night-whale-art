using System;
using System.Collections.Generic;
using System.Net;
using System.Net.Http;
using System.Text;
using System.Threading;
using System.Threading.Tasks;
using Timotheia;

namespace OfflineTest
{
    /// <summary>
    /// Offline checks, no network and no test framework: run the program,
    /// it exits non-zero on the first failed assertion.
    ///
    ///   dotnet run --project tests/OfflineTest
    /// </summary>
    public static class Program
    {
        private static int _checks;

        public static async Task<int> Main()
        {
            // JSON: nested values, precision, escapes, round-trip.
            var parsed = Json.ParseObject(
                "{\"id\":\"abc\",\"amount\":\"25\",\"fee\":0,\"nested\":{\"ok\":true}," +
                "\"list\":[1,2.50,null],\"text\":\"a\\\"b\\n\\u00e9\"}");
            Check("abc".Equals(parsed["id"]), "string field");
            Check(new JsonNumber("0").Equals(parsed["fee"]), "zero stays exact");
            Check(true.Equals(((Dictionary<string, object?>)parsed["nested"]!)["ok"]), "nested boolean");
            var list = (List<object?>)parsed["list"]!;
            Check(list.Count == 3 && list[2] == null, "array with null");
            Check(new JsonNumber("2.50").Equals(list[1]), "decimal scale preserved");
            Check("a\"b\n\u00e9".Equals(parsed["text"]), "escapes decoded");
            var roundTrip = Json.ParseObject(Json.Stringify(parsed));
            Check(roundTrip["text"]!.Equals(parsed["text"]), "stringify round-trip");
            Check(Json.Stringify(parsed).Contains("2.50"), "number raw text survives stringify");

            // JSON: malformed input is rejected, not silently repaired.
            Check(ThrowsArgument(() => Json.Parse("{\"a\":}")), "malformed object rejected");
            Check(ThrowsArgument(() => Json.Parse("[1,2] trailing")), "trailing characters rejected");

            // Units rule: whole-units strings only.
            Check(TimotheiaClient.ValidateWholeUnits("25") == "25", "whole amount ok");
            Check(TimotheiaClient.ValidateWholeUnits("0.01") == "0.01", "fractional amount ok");
            Check(ThrowsArgument(() => TimotheiaClient.ValidateWholeUnits("1e6")), "exponent amount rejected");
            Check(ThrowsArgument(() => TimotheiaClient.ValidateWholeUnits("-5")), "negative amount rejected");
            Check(ThrowsArgument(() => TimotheiaClient.ValidateWholeUnits("")), "empty amount rejected");
            Check(ThrowsArgument(() => TimotheiaClient.ValidateWholeUnits("1,000")), "separator amount rejected");

            // Address shape.
            Check(TimotheiaClient.IsEvmAddress("0x09B8a527BB6a9F1bee5f5334ACD849011e9067BF"), "evm address ok");
            Check(!TimotheiaClient.IsEvmAddress("0x1234"), "short address rejected");

            // Transport: dryRun is forced on, even over a caller false, and
            // the request body keeps whole-units amounts as strings.
            var handler = new RecordingHandler(
                "{\"wouldCreate\":true,\"simulated\":{}}", HttpStatusCode.OK);
            var client = new TimotheiaClient(
                TimotheiaClient.DefaultBaseUrl, "base", handler);
            var planned = await client.PlanTemplateAsync("arbiter_escrow",
                new Dictionary<string, object?>
                {
                    ["chain"] = "base",
                    ["payer"] = "0x0000000000000000000000000000000000000001",
                    ["payee"] = "0x0000000000000000000000000000000000000002",
                    ["amount"] = "25",
                    ["dryRun"] = false,
                });
            Check(true.Equals(planned["wouldCreate"]), "plan answer parsed");
            Check(handler.LastMethod == HttpMethod.Post, "plan uses POST");
            Check(handler.LastUri!.AbsolutePath == "/api/v1/templates", "plan path");
            var sent = Json.ParseObject(handler.LastBody!);
            Check(true.Equals(sent["dryRun"]), "dryRun forced true");
            Check("25".Equals(sent["amount"]), "amount stays whole-units string");

            // Transport: query values are encoded, cannot break out.
            var getHandler = new RecordingHandler("{\"ok\":true}", HttpStatusCode.OK);
            var getClient = new TimotheiaClient(
                TimotheiaClient.DefaultBaseUrl, "base", getHandler);
            await getClient.ResolveAsync("pay 0xB 5 USDC, 0xC confirms");
            Check(getHandler.LastUri!.Query.Contains("need=pay%200xB%205%20USDC%2C%200xC%20confirms"),
                "query encoded: " + getHandler.LastUri.Query);
            Check(getHandler.LastUri.Query.Contains("chain=base"), "chain parameter present");

            // Error shape: {error:{code,message,retryable}} over HTTP.
            var errorHandler = new RecordingHandler(
                "{\"error\":{\"code\":\"template_not_supported\"," +
                "\"message\":\"not on solana\",\"retryable\":false}}",
                (HttpStatusCode)422);
            var errorClient = new TimotheiaClient(
                TimotheiaClient.DefaultBaseUrl, "solana", errorHandler);
            try
            {
                await errorClient.PlanTemplateAsync("price_trigger", null);
                Check(false, "structured error thrown");
            }
            catch (TimotheiaClient.ApiException e)
            {
                Check(e.Status == 422 && e.Code == "template_not_supported" && !e.Retryable,
                    "structured error parsed");
            }

            // Error shape: x402-style {error:"text"}.
            var stringErrorHandler = new RecordingHandler(
                "{\"error\":\"in_progress\"}", HttpStatusCode.Conflict);
            var stringErrorClient = new TimotheiaClient(
                TimotheiaClient.DefaultBaseUrl, "base", stringErrorHandler);
            try
            {
                await stringErrorClient.InfoAsync();
                Check(false, "string error thrown");
            }
            catch (TimotheiaClient.ApiException e)
            {
                Check(e.Code == "in_progress", "string error parsed");
            }

            Console.WriteLine("OfflineTest: " + _checks + " checks passed");
            return 0;
        }

        private sealed class RecordingHandler : HttpMessageHandler
        {
            private readonly string _body;
            private readonly HttpStatusCode _status;

            internal HttpMethod? LastMethod;
            internal Uri? LastUri;
            internal string? LastBody;

            internal RecordingHandler(string body, HttpStatusCode status)
            {
                _body = body;
                _status = status;
            }

            protected override async Task<HttpResponseMessage> SendAsync(
                HttpRequestMessage request, CancellationToken cancellationToken)
            {
                LastMethod = request.Method;
                LastUri = request.RequestUri;
                LastBody = request.Content == null
                    ? null
                    : await request.Content.ReadAsStringAsync(cancellationToken);
                return new HttpResponseMessage(_status)
                {
                    Content = new StringContent(_body, Encoding.UTF8, "application/json"),
                };
            }
        }

        private static void Check(bool condition, string label)
        {
            _checks++;
            if (!condition) throw new InvalidOperationException("FAILED: " + label);
        }

        private static bool ThrowsArgument(Action action)
        {
            try
            {
                action();
                return false;
            }
            catch (ArgumentException)
            {
                return true;
            }
        }
    }
}
