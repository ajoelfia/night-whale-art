using System;
using System.Collections.Generic;
using System.Threading.Tasks;

namespace Timotheia
{
    /// <summary>
    /// Command-line smoke entry point. Read and plan only: nothing here
    /// signs, sends, or moves funds.
    ///
    ///   dotnet run -- info
    ///   dotnet run -- templates
    ///   dotnet run -- read &lt;agreementId&gt; [chain]
    ///   dotnet run -- plan &lt;plain words...&gt;
    ///   dotnet run -- preview &lt;to&gt; &lt;calldataHex&gt; [chain]
    ///   dotnet run -- plan-template &lt;template&gt; &lt;payer&gt; &lt;payee&gt; &lt;amount&gt; [chain]
    /// </summary>
    public static class Program
    {
        public static async Task<int> Main(string[] args)
        {
            if (args.Length == 0)
            {
                Console.Error.WriteLine(
                    "usage: info | templates | read <id> [chain] | plan <words...> | " +
                    "preview <to> <data> [chain] | plan-template <template> <payer> <payee> <amount> [chain]");
                return 2;
            }

            string command = args[0];
            int needed = command switch
            {
                "read" => 2,
                "plan" => 2,
                "preview" => 3,
                "plan-template" => 5,
                _ => 1,
            };
            if (args.Length < needed)
            {
                Console.Error.WriteLine("missing arguments for: " + command);
                return 2;
            }

            try
            {
                switch (command)
                {
                    case "info":
                        Print(await new TimotheiaClient().InfoAsync());
                        break;
                    case "templates":
                        Console.WriteLine(Json.Stringify(await new TimotheiaClient().TemplatesAsync()));
                        break;
                    case "read":
                    {
                        string chain = args.Length > 2 ? args[2] : TimotheiaClient.DefaultChain;
                        Print(await new TimotheiaClient(chain).ReadDealAsync(args[1]));
                        break;
                    }
                    case "plan":
                        Print(await new TimotheiaClient().ResolveAsync(
                            string.Join(" ", args, 1, args.Length - 1)));
                        break;
                    case "preview":
                    {
                        string chain = args.Length > 3 ? args[3] : TimotheiaClient.DefaultChain;
                        Print(await new TimotheiaClient(chain).PreviewAsync(args[1], args[2]));
                        break;
                    }
                    case "plan-template":
                    {
                        string chain = args.Length > 5 ? args[5] : TimotheiaClient.DefaultChain;
                        var parameters = new Dictionary<string, object?>
                        {
                            ["chain"] = chain,
                            ["payer"] = args[2],
                            ["payee"] = args[3],
                            ["amount"] = TimotheiaClient.ValidateWholeUnits(args[4]),
                        };
                        Print(await new TimotheiaClient(chain).PlanTemplateAsync(args[1], parameters));
                        break;
                    }
                    default:
                        Console.Error.WriteLine("unknown command: " + command);
                        return 2;
                }
                return 0;
            }
            catch (TimotheiaClient.ApiException e)
            {
                Console.Error.WriteLine(
                    "API error " + e.Status + " " + e.Code + ": " + e.Message +
                    (e.Retryable ? " (retryable)" : ""));
                return 1;
            }
        }

        private static void Print(Dictionary<string, object?> value)
        {
            Console.WriteLine(Json.Stringify(value));
        }
    }
}
